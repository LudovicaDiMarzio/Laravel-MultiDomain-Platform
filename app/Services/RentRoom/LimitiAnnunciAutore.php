<?php

namespace App\Services\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use App\Models\RentRoom\Stanza;
use App\Models\RentRoom\Utente;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

/**
 * Limiti agli annunci aperti di uno stesso studente: evita che mandi più volte lo stesso annuncio
 * o annunci che si contraddicano. Dipendono solo dai dati dello studente, per questo si
 * controllano subito, quando invia il form, e non all'approvazione.
 * Complementare a DisponibilitaAlloggio, che invece guarda gli annunci di tutti sullo stesso alloggio.
 *
 * Contano gli annunci "aperti" dell'autore (attivi o in approvazione, non scaduti). Regole:
 * - un solo cercasi aperto alla volta;
 * - un solo subentro aperto alla volta (si lascia un solo posto, il proprio);
 * - coinquilino e subentro aperti devono riguardare lo stesso appartamento (si vive in un solo alloggio); TODO: DA RIVEDERE (PROBABILMENTE DA TOGLIERE)
 * - subentro e cercasi coinquilino possono convivere, ricerca alloggio e cercasi coinquilino no. TODO: DA AGGIUNGERE QUESTO CONTROLLO
 * - una stanza offerta per intero non può avere un altro annuncio dello stesso autore;
 * - i posti letto offerti dallo stesso autore in una stanza sono al massimo posti_letto - 1: chi offre 
 *   un posto letto sta occupando uno dei posti di quella stanza. TODO: DA RIVEDERE
 * 
 * Le regole si dividono in due gruppi, che il form delgi studenti controlla in momenti diversi:
 * - blocchi generali (cercasi, subentro, appartamento): valgono per tutto il form;
 * - blocchi sulla stanza (stanza intera, posti letto): valgono per ogni singola scelta.
 * 
 * I messaggi descrivono soltanto il limite: l'invito a chiudere l'altro annuncio lo aggiunge chi chiama.
 */
class LimitiAnnunciAutore
{
    /**
     * Cerca un conflitto tra il nuovo annuncio e gli altri annunci aperti dello stesso autore.
     * Usato al salvataggio ed al rinnovo, dove serve solo il messaggio.
     *
     * @param  Utente  $autore  lo studente che pubblica
     * @param  TipoAnnuncio  $tipo  cercasi, coinquilino o subentro
     * @param  Appartamento|null  $appartamento  obbligatorio per coinquilino e subentro
     * @param  TipologiaAlloggio|null  $tipologia  stanza o posto letto (per coinquilino e subentro)
     * @param  Stanza|null  $stanza  obbligatoria per coinquilino e subentro
     * @param  Annuncio|null  $escludi  l'annuncio stesso, quando lo si rinnova: non è in conflitto con sé
     * @return string|null il messaggio per l'utente se c'è un conflitto, altrimenti null
     */
    public function conflitto(
        Utente $autore,
        TipoAnnuncio $tipo,
        ?Appartamento $appartamento = null,
        ?TipologiaAlloggio $tipologia = null,
        ?Stanza $stanza = null,
        ?Annuncio $escludi = null
    ): ?string {
        $conAlloggio = $tipo !== TipoAnnuncio::RicercaAlloggio;

        if ($conAlloggio && ($appartamento === null || $stanza === null || $tipologia === null)) {
            throw new InvalidArgumentException('Coinquilino e subentro richiedono appartamento, stanza e tipologia.');
        }

        $altri = $this->annunciAperti($autore, $escludi);

        $conflitto = $this->bloccoGenerale($altri, $tipo, $appartamento);

        if ($conflitto === null && $conAlloggio) {
            $conflitto = $this->bloccoStanza($altri, $tipologia, $stanza);
        }

        return $conflitto['messaggio'] ?? null;
    }

    /**
     * Per il form: il limite che vale per tutto il form, prima ancora di scegliere la stanza
     * (già un cercasi aperto, già un subentro aperto o annunci per un altro appartamento).
     *
     * @param  Utente  $autore
     * @param  TipoAnnuncio  $tipo
     * @param  Appartamento|null  $appartamento  se c'è, controlla anche che non abbia annunci per un altro appartamento
     * @return array{messaggio: string, annunci: list<array<string, mixed>>}|null  null se si può procedere
     */
    public function bloccoPerForm(Utente $autore, TipoAnnuncio $tipo, ?Appartamento $appartamento = null): ?array
    {
        return $this->perVista($this->bloccoGenerale($this->annunciAperti($autore), $tipo, $appartamento));
    }

    /**
     * Per il form: per ogni stanza dell'appartamento, se si può ancora offrire come stanza intera e
     * come posto letto, oppure il limite che lo impedisce. Una sola query, poi le regole in memoria.
     * Il posto letto è calcolato solo per le stanze condivise (almeno 2 posti), le altre non lo prevedono.
     *
     * @param  Utente  $autore
     * @param  Appartamento  $appartamento  con le stanze già caricate (altrimenti si caricano qui)
     * @return array<int, array{stanza: array|null, posto_letto: array|null}>  per id di stanza; null = scelta possibile
     */
    public function opzioniStanze(Utente $autore, Appartamento $appartamento): array
    {
        $altri = $this->annunciAperti($autore);
        $stanze = [];

        foreach ($appartamento->stanze as $stanza) {
            $stanze[$stanza->id] = [
                'stanza' => $this->perVista($this->bloccoStanza($altri, TipologiaAlloggio::Stanza, $stanza)),
                'posto_letto' => $stanza->posti_letto < 2
                    ? null
                    : $this->perVista($this->bloccoStanza($altri, TipologiaAlloggio::PostoLetto, $stanza)),
            ];
        }

        return $stanze;
    }

    /**
     * Gli annunci aperti dell'autore (attivi o in approvazione, non scaduti): l'unica query del controllo.
     *
     * @param  Utente  $autore
     * @param  Annuncio|null  $escludi  annuncio da non considerare (quello che si sta rinnovando)
     * @return Collection<int, Annuncio>
     */
    private function annunciAperti(Utente $autore, ?Annuncio $escludi = null): Collection
    {
        return Annuncio::aperti()
            ->where('autore_id', $autore->id)
            ->when($escludi, fn ($query) => $query->whereKeyNot($escludi->getKey()))
            ->get();
    }

    /**
     * Regole che non dipendono dalla stanza: un solo cercasi e un solo subentro aperti, e un solo
     * appartamento per tutti gli annunci di coinquilino e subentro.
     *
     * @param  Collection<int, Annuncio>  $altri  annunci aperti dell'autore
     * @param  TipoAnnuncio  $tipo
     * @param  Appartamento|null  $appartamento
     * @return array{messaggio: string, annunci: Collection<int, Annuncio>}|null
     */
    private function bloccoGenerale(Collection $altri, TipoAnnuncio $tipo, ?Appartamento $appartamento): ?array
    {
        $stessoTipo = $altri->where('tipo', $tipo);

        if ($tipo === TipoAnnuncio::RicercaAlloggio && $stessoTipo->isNotEmpty()) {
            return $this->conflittoCon('Hai già un annuncio Cercasi aperto.', $stessoTipo);
        }

        if ($tipo === TipoAnnuncio::Subentro && $stessoTipo->isNotEmpty()) {
            return $this->conflittoCon('Hai già un annuncio di subentro aperto.', $stessoTipo);
        }

        // Uno studente vive in un solo appartamento: tutti i suoi annunci aperti devono riguardare quello.
        if ($appartamento !== null) {
            $altroAppartamento = $altri
                ->whereIn('tipo', [TipoAnnuncio::RicercaCoinquilino, TipoAnnuncio::Subentro])
                ->filter(fn (Annuncio $a) => (int) $a->appartamento_id !== $appartamento->id);

            if ($altroAppartamento->isNotEmpty()) {
                return $this->conflittoCon('Hai già un annuncio aperto per un altro appartamento: si vive in un solo alloggio.', $altroAppartamento);
            }
        }

        return null;
    }

    /**
     * Regole sulla singola stanza: una stanza intera non ha altri annunci dello stesso autore, e i posti
     * letto che offre sono al massimo posti_letto - 1 (uno dei posti è il suo).
     *
     * @param  Collection<int, Annuncio>  $altri  annunci aperti dell'autore
     * @param  TipologiaAlloggio  $tipologia  stanza o posto letto
     * @param  Stanza  $stanza
     * @return array{messaggio: string, annunci: Collection<int, Annuncio>}|null
     */
    private function bloccoStanza(Collection $altri, TipologiaAlloggio $tipologia, Stanza $stanza): ?array
    {
        $suStanza = $altri
            ->whereIn('tipo', [TipoAnnuncio::RicercaCoinquilino, TipoAnnuncio::Subentro])
            ->where('stanza_id', $stanza->id);

        // Stanza offerta per intero: nessun altro annuncio dello stesso autore su quella stanza.
        if ($tipologia === TipologiaAlloggio::Stanza && $suStanza->isNotEmpty()) {
            return $this->conflittoCon('Hai già un annuncio aperto per questa stanza.', $suStanza);
        }

        if ($tipologia === TipologiaAlloggio::PostoLetto) {
            // Non si offre un posto letto se si sta già offrendo l'intera stanza.
            $stanzeIntere = $suStanza->where('tipologia', TipologiaAlloggio::Stanza);

            if ($stanzeIntere->isNotEmpty()) {
                return $this->conflittoCon('Stai già offrendo questa stanza per intero.', $stanzeIntere);
            }

            // Chi offre un posto letto occupa uno dei posti della stanza: ne restano al massimo
            // posti_letto - 1 da offrire. Es. stanza da 3 posti: al massimo 2 annunci.
            $postiGiaOfferti = $suStanza->where('tipologia', TipologiaAlloggio::PostoLetto);

            if ($postiGiaOfferti->count() >= $stanza->posti_letto - 1) {
                return $this->conflittoCon('Hai già pubblicato un annuncio per ogni posto letto libero di questa stanza (uno dei posti è il tuo).', $postiGiaOfferti);
            }
        }

        return null;
    }

    /**
     * Costruisce il risultato di un conflitto: il messaggio e gli annunci che lo causano.
     *
     * @param  string  $messaggio
     * @param  Collection<int, Annuncio>  $annunci
     * @return array{messaggio: string, annunci: Collection<int, Annuncio>}
     */
    private function conflittoCon(string $messaggio, Collection $annunci): array
    {
        return ['messaggio' => $messaggio, 'annunci' => $annunci];
    }

    /**
     * Converte un conflitto in dati semplici per le viste. Gli annunci sono sempre dello studente
     * (sono i suoi), quindi "proprio" è vero: la vista può linkarli a "I miei annunci".
     *
     * @param  array{messaggio: string, annunci: Collection<int, Annuncio>}|null  $conflitto
     * @return array{messaggio: string, annunci: list<array<string, mixed>>}|null
     */
    private function perVista(?array $conflitto): ?array
    {
        if ($conflitto === null) {
            return null;
        }

        return [
            'messaggio' => $conflitto['messaggio'],
            'annunci' => $conflitto['annunci']->map(fn (Annuncio $annuncio) => [
                'id' => $annuncio->id,
                'titolo' => $annuncio->titolo,
                'proprio' => true,
                'autore' => '',
            ])->values()->all(),
        ];
    }
}