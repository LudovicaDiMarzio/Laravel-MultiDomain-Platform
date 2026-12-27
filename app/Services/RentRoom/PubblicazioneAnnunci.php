<?php

namespace App\Services\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\StatoAnnuncio;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use App\Models\RentRoom\Stanza;
use App\Models\RentRoom\Utente;
use Illuminate\Support\Facades\DB;

/**
 * Operazioni sul ciclo di vita di un annuncio che devono rispettare le regole di business:
 * pubblicare (o inviare in approvazione), approvare e rinnovare. È l'unica classe che apre le
 * transazioni, blocca le righe e chiama le regole; non conosce HTTP, né Form Request, né viste.
 *
 * Divisione dei compiti:
 * - le regole (CoesistenzaAnnunci, RegoleCoerenza) decidono, su dati già caricati, senza query;
 * - questa classe carica i dati, mantiene il blocco, chiama le regole e salva;
 * - i permessi li verificano le Policy prima di arrivare qui; chiudere e rifiutare sono transizioni
 *   del Model (Annuncio::chiudi(), rifiuta()) e non hanno regole di business da proteggere.
 *
 * Concorrenza: ogni operazione apre una transazione e blocca (lockForUpdate) prima la riga dell'appartamento
 * e poi quella dell'autore, sempre in quest'ordine, così due richieste non si bloccano a vicenda.
 * Le regole D guardano gli annunci di tutti sull'appartamento, per questo si blocca l'appartamento; le regole A
 * guardano gli annunci dello stesso studente, per questo si blocca l'autore.
 *
 * Quando una regola è violata, le operazioni lanciano RegolaViolata e la transazione viene annullata.
 */
class PubblicazioneAnnunci
{
    /**
     * @param CoesistenzaAnnunci $coesistenza regole D e A
     * @param RegoleCoerenza $coerenza regole C
     */
    public function __construct(
        private readonly CoesistenzaAnnunci $coesistenza,
        private readonly RegoleCoerenza $coerenza,
    ) {
    }

    /**
     * Pubblica un annuncio nuovo. Lo stato dipende dal tipo: offerta e Cercasi alloggio nascono attivi;
     * Cercasi coinquilino e Subentro nascono in approvazione, e li attiva il proprietario dell'appartamento.
     *
     * Regole applicate:
     * - C (coerenza) a tutti gli annunci con alloggio;
     * - D (disponibilità) alle sole offerte, che nascono attive. Gli annunci in approvazione non occupano
     *   ancora l'alloggio: D si controlla quando vengono approvati;
     * - A (limiti dell'autore) a tutti gli annunci degli studenti, cioè a tutti tranne le offerte.
     *
     * @param  Utente  $autore  chi pubblica
     * @param  TipoAnnuncio  $tipo  deciso dal sistema (rotta o controller), mai dal form
     * @param  array<string, mixed>  $dati  i dati validati. Per i tipi con alloggio contengono appartamento_id
     * @return Annuncio  l'annuncio salvato
     *
     * @throws RegolaViolata se una regola di business non è rispettata
     */
    public function pubblica(Utente $autore, TipoAnnuncio $tipo, array $dati): Annuncio
    {
        // Per l'appartamento intero la stanza non ha senso: anche se arrivasse dal form, si ignora.
        if (($dati['tipologia'] ?? null) === TipologiaAlloggio::AppartamentoIntero->value) {
            $dati['stanza_id'] = null;
        }

        return DB::connection('rentroom')->transaction(function () use ($autore, $tipo, $dati): Annuncio {
            $appartamento = $this->bloccaAppartamento($dati['appartamento_id'] ?? null);

            // C4: l'offerta riguarda un appartamento del proprietario che la pubblica. La Request lo controlla già
            // per mostrare l'errore sul campo; qui è la rete di sicurezza, a costo zero (l'appartamento è già caricato).
            if ($tipo === TipoAnnuncio::OffertaAlloggio
                && ($appartamento === null || (int) $appartamento->proprietario_id !== (int) $autore->getKey())) {
                throw new RegolaViolata(new Violazione(CodiceViolazione::AppartamentoNonDelProprietario));
            }

            if ($tipo !== TipoAnnuncio::OffertaAlloggio) {
                $this->bloccaAutore($autore);
            }

            // make() imposta autore_id dalla relazione; tipo, stato e scadenza li decide il sistema
            // (non sono in $fillable, quindi non possono arrivare dal form).
            $annuncio = $autore->annunci()->make($dati);
            $annuncio->tipo = $tipo;
            $annuncio->stato = $this->statoIniziale($tipo);
            $annuncio->scade_il = today()->addDays(Annuncio::DURATA_GIORNI);

            // Le regole sono pure: le relazioni che usano si caricano qui, una volta sola.
            if ($appartamento !== null) {
                $annuncio->setRelation('appartamento', $appartamento);
                $annuncio->setRelation('stanza', $annuncio->stanza_id ? Stanza::find($annuncio->stanza_id) : null);
            }

            $violazione = $this->coerenza->verifica($annuncio);

            if ($violazione === null && $annuncio->stato === StatoAnnuncio::Attivo && $appartamento !== null) {
                $violazione = $this->coesistenza->perAlloggio($annuncio, Annuncio::attivi()->diAppartamento($appartamento)->get());
            }

            if ($violazione === null && $tipo !== TipoAnnuncio::OffertaAlloggio) {
                $violazione = $this->coesistenza->perAutore($annuncio, $this->apertiDi($autore));
            }

            $this->lanciaSe($violazione);

            $annuncio->save();

            return $annuncio;
        });
    }

    /**
     * Approva un annuncio in approvazione: ripete il controllo di disponibilità (nel frattempo la situazione
     * può essere cambiata), lo rende attivo e fa ripartire la durata da oggi.
     *
     * @param  Annuncio  $annuncio  l'annuncio da approvare; si riallinea ai dati correnti dentro la transazione
     * @return void
     *
     * @throws RegolaViolata se l'annuncio non è più in approvazione o si sovrappone ad altri annunci attivi
     */
    public function approva(Annuncio $annuncio): void 
    {
        DB::connection('rentroom')->transaction(function () use ($annuncio): void {
            $this->bloccaEAggiorna($annuncio);

            if ($annuncio->stato !== StatoAnnuncio::InApprovazione || $annuncio->isScaduto()) {
                throw new RegolaViolata(new Violazione(CodiceViolazione::StatoCambiato));
            }

            $this->lanciaSe($this->ostacoli($annuncio));

            $annuncio->attiva();
            $annuncio->save();
        });
    }

    /**
     * Rinnova un annuncio attivo: la scadenza riparte da oggi. Vale per due casi:
     * - annuncio attivo: se era già scaduto torna visibile ed occupa di nuovo l'alloggio, quindi si ripetono i
     *   controlli di disponibilità (D) e, per gli studenti, i limiti dell'autore (A);
     * - richiesta in approvazione scaduta (il proprietario non ha risposto in tempo): il "rinnovo" la reinvia
     *   al proprietario. Non occupa ancora l'alloggio, quindi si ripetono solo i limiti dell'autore (A): la
     *   disponibilità (D) si controlla quando il proprietario approva.
     *
     * @param  Annuncio  $annuncio  l'annuncio da rinnovare; si riallinea ai dati correnti dentro la transazione
     * @return void
     *
     * @throws RegolaViolata se l'annuncio non è più rinnovabile o non può rientrare tra quelli aperti
     */
    public function rinnova(Annuncio $annuncio): void
    {
        DB::connection('rentroom')->transaction(function () use ($annuncio): void {
            $this->bloccaEAggiorna($annuncio);

            $richiestaScaduta = $annuncio->stato === StatoAnnuncio::InApprovazione && $annuncio->isScaduto();

            if ($annuncio->stato !== StatoAnnuncio::Attivo && ! $richiestaScaduta) {
                throw new RegolaViolata(new Violazione(CodiceViolazione::StatoCambiato));
            }

            $this->lanciaSe($richiestaScaduta ? $this->ostacoliDellAutore($annuncio) : $this->ostacoli($annuncio));

            $annuncio->prolunga();
            $annuncio->save();
        });
    }

    /**
     * Cosa impedirebbe, in questo momento, di rendere attivo (o di riaprire) l'annuncio. Non blocca nulla e non
     * scrive: serve alle operazioni di questa classe (dentro la transazione, con i blocchi già presi) e alle
     * pagine che vogliono mostrare l'ostacolo e gli annunci che lo causano (es. approvazioni, rinnovo).
     *
     * - Disponibilità (D): sempre, se l'annuncio ha un appartamento;
     * - limiti dell'autore (A): solo se l'annuncio è di uno studente e oggi non è aperto (scaduto), perché un
     *   annuncio già aperto è già stato valutato rispetto agli altri dello studente.
     *
     * @param  Annuncio  $annuncio  un annuncio salvato
     * @return Violazione|null  il primo ostacolo trovato, oppure null
     */
    public function ostacoli(Annuncio $annuncio): ?Violazione 
    {
        return $this->ostacoliDiDisponibilita($annuncio) ?? $this->ostacoliDellAutore($annuncio);
    }

    /**
     * Regole D (disponibilità) per un annuncio salvato: si sovrappone agli annunci attivi del suo appartamento?
     *
     * @param  Annuncio  $annuncio
     * @return Violazione|null
     */
    private function ostacoliDiDisponibilita(Annuncio $annuncio): ?Violazione
    {
        if ($annuncio->appartamento_id === null) {
            return null;
        }

        // CoesistenzaAnnunci è pura e per un posto letto deve conoscere i posti della stanza,
        // ma non può fare query. Se la relazione manca lancia un'eccezione, quindi la carichiamo prima qui.
        $annuncio->loadMissing('stanza'); // carica la relazione solo se non è già caricata, altrimenti non fa nulla

        return $this->coesistenza->perAlloggio(
            $annuncio,
            Annuncio::attivi()->diAppartamento($annuncio->appartamento_id)->get()
        );
    }

    /**
     * Regole A (limiti dell'autore) per un annuncio salvato di uno studente che oggi non è aperto (scaduto):
     * può rientrare tra gli annunci aperti dello studente? Per un annuncio già aperto, o del proprietario, non c'è nulla da controllare.
     *
     * @param  Annuncio  $annuncio
     * @return Violazione|null
     */
    private function ostacoliDellAutore(Annuncio $annuncio): ?Violazione
    {
        if ($annuncio->tipo === TipoAnnuncio::OffertaAlloggio || $annuncio->isAperto()) {
            return null;
        }

        $annuncio->loadMissing('stanza');

        return $this->coesistenza->perAutore($annuncio, $this->apertiDi($annuncio->autore_id));
    }

    /**
     * Stato con cui nasce un annuncio: attivo se non c'è nessuno che debba approvarlo.
     * Cercasi coinquilino e Subentro riguardano un appartamento che ha un proprietario, e restano
     * invisibili finché non li approva (conferma così anche che lo studente ne è l'inquilino).
     *
     * @param  TipoAnnuncio  $tipo
     * @return StatoAnnuncio
     */
    private function statoIniziale(TipoAnnuncio $tipo): StatoAnnuncio
    {
        return match ($tipo) {
            TipoAnnuncio::OffertaAlloggio, TipoAnnuncio::RicercaAlloggio => StatoAnnuncio::Attivo,
            TipoAnnuncio::RicercaCoinquilino, TipoAnnuncio::Subentro => StatoAnnuncio::InApprovazione,
        };
    }

    /**
     * Blocca la riga dell'appartamento fino alla fine della transazione e la restituisce con le stanze.
     * Due richieste sullo stesso appartamento vengono così eseguite una dopo l'altra: la seconda vede
     * ciò che ha salvato la prima. Senza id (Cercasi alloggio) non c'è nulla da bloccare.
     *
     * @param  int|string|null  $id
     * @return Appartamento|null
     */
    private function bloccaAppartamento(int|string|null $id): ?Appartamento
    {
        if ($id === null || $id === '') {
            return null;
        }

        return Appartamento::whereKey($id)->lockForUpdate()->with('stanze')->firstOrFail();
    }

    /**
     * Blocca la riga dell'autore fino alla fine della transazione: un doppio clic produce due richieste
     * simultanee, che senza blocco vedrebbero entrambe "nessun annuncio aperto".
     *
     * @param  Utente  $autore
     * @return void
     */
    private function bloccaAutore(Utente $autore): void
    {
        Utente::whereKey($autore->getKey())->lockForUpdate()->first(); 
    }

    /**
     * Prende i blocchi (prima appartamento, poi autore) per un annuncio già salvato e lo ricarica dal
     * database: lo stato letto prima della transazione potrebbe essere cambiato.
     *
     * @param  Annuncio  $annuncio
     * @return void
     */
    private function bloccaEAggiorna(Annuncio $annuncio): void
    {
        $this->bloccaAppartamento($annuncio->appartamento_id);

        if ($annuncio->tipo !== TipoAnnuncio::OffertaAlloggio) {
            $this->bloccaAutore($annuncio->autore()->firstOrFail());
        }

        // Ricarichiamo dal db i dati dell'annuncio. L'annuncio arriva dalla rotta, letto PRIMA di 
        // entrare nella transazione; nel frattempo un'altra richiesta potrebbe averlo cambiato.
        $annuncio->refresh(); 
    }

    /**
     * Gli annunci aperti di un autore, su qualunque appartamento: l'insieme per le regole A.
     * Si caricano le stanze perché la regola A4 deve conoscere i posti letto.
     *
     * @param  Utente|int  $autore
     * @return \Illuminate\Database\Eloquent\Collection<int, Annuncio>
     */
    private function apertiDi(Utente|int $autore)
    {
        return Annuncio::aperti()->diAutore($autore)->with('stanza')->get();
    }

    /**
     * Lancia RegolaViolata se c'è una violazione.
     *
     * @param  Violazione|null  $violazione
     * @return void
     *
     * @throws RegolaViolata
     */
    private function lanciaSe(?Violazione $violazione): void
    {
        if ($violazione !== null) {
            throw new RegolaViolata($violazione);
        }
    }
}