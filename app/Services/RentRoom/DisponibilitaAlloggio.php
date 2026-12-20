<?php

namespace App\Services\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use App\Models\RentRoom\Stanza;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

/**
 * Regole anti-doppioni: verifica se un annuncio può diventare attivo senza sovrapporsi a
 * quelli già attivi sullo stesso alloggio. È l'unico punto in cui le regole sono scritte:
 * lo usano la pubblicazione dell'offerta del proprietario, il rinnovo di un annuncio scaduto
 * e l'approvazione degli annunci degli studenti e il form di pubblicazione, che con opzioni()
 * disabilita in anticipo le scelte che darebbero un conflitto.
 *
 * Regole:
 * - un annuncio attivo sull'intero appartamento esclude tutti gli altri su quell'appartamento;
 * - una stanza offerta per intero esclude altri annunci su quella stanza (anche per posto letto);
 * - in una stanza condivisa, gli annunci per posto letto sono al massimo quanti i posti_letto.
 *
 * Contano solo gli annunci "visibili" (attivi e non scaduti): quelli in approvazione non
 * bloccano nessuno, il controllo si fa quando diventano attivi.
 *
 * I messaggi descrivono soltanto il conflitto, senza dire cosa fare: l'invito a chiudere
 * l'altro annuncio lo aggiunge chi chiama, a seconda di dove si trova l'utente.
 */
class DisponibilitaAlloggio
{
    /**
     * Cerca un conflitto e restituisce solo il messaggio, per chi non ha bisogno di sapere
     * quali annunci lo causano (pubblicazione, rinnovo, avviso allo studente).
     *
     * @param  Appartamento  $appartamento  l'appartamento dell'annuncio
     * @param  TipologiaAlloggio  $tipologia  cosa si offre: intero, stanza o posto letto
     * @param  Stanza|null  $stanza  la stanza offerta (obbligatoria per stanza e posto letto)
     * @param  Annuncio|null  $escludi  l'annuncio stesso, quando lo si rinnova o approva: non è in conflitto con sé
     * @return string|null il messaggio per l'utente se c'è un conflitto, altrimenti null
     */
    public function conflitto(
        Appartamento $appartamento,
        TipologiaAlloggio $tipologia,
        ?Stanza $stanza = null,
        ?Annuncio $escludi = null
    ): ?string {
        return $this->dettaglioConflitto($appartamento, $tipologia, $stanza, $escludi)['messaggio'] ?? null;
    }

    /**
     * Cerca un conflitto e restituisce il messaggio insieme agli annunci che lo causano:
     * serve alla pagina di approvazione, per mostrare al proprietario cosa deve chiudere.
     *
     * Da chiamare, quando l'esito decide un salvataggio, dentro una transazione che ha bloccato
     * la riga dell'appartamento (lockForUpdate), altrimenti due richieste simultanee potrebbero
     * passare entrambe.
     *
     * @param  Appartamento  $appartamento
     * @param  TipologiaAlloggio  $tipologia
     * @param  Stanza|null  $stanza
     * @param  Annuncio|null  $escludi
     * @return array{messaggio: string, annunci: Collection<int, Annuncio>}|null  null se non ci sono conflitti
     */
    public function dettaglioConflitto(
        Appartamento $appartamento,
        TipologiaAlloggio $tipologia,
        ?Stanza $stanza = null,
        ?Annuncio $escludi = null
    ): ?array {
        if ($tipologia !== TipologiaAlloggio::AppartamentoIntero && $stanza === null) {
            throw new InvalidArgumentException('Per una stanza o un posto letto serve la stanza.');
        }

        // Una sola query: gli annunci già attivi sull'appartamento.
        $esistenti = Annuncio::visibili()
            ->where('appartamento_id', $appartamento->id)
            ->when($escludi, fn ($query) => $query->whereKeyNot($escludi->getKey()))
            ->get();

        return $this->valuta($esistenti, $tipologia, $stanza);
    }

    /**
     * Per il form di pubblicazione: cosa si può ancora offrire su un appartamento e, per ciò che 
     * non si può, perché. Fa una sola query sugli annunci attivi e poi valuta le regole in memoria
     * per ogni scelta possibile (intero, ogni stanza, ogni posto letto).
     * 
     * Il risultato contiene solo array e testi, pronto per essere passato a JavaScript con @json:
     * - annunciAttivi: quanti annunci attivi ha l'appartamento;
     * - disponibile: false se non si può offrire più nulla;
     * - tipologie: per appartamento_intero, stanza e posto_letto, null se si può offrire, altrimenti
     *   il conflitto; "stanza" e "posto_letto" sono bloccati solo se lo sono tutte le stanze;
     * - stanze: per ogni id di stanza, il conflitto di "stanza" e di "posto_letto" (o null).
     * Un conflitto è {messaggio, annunci: [{id, titolo, proprio, autore}]}; "proprio" indica un 
     * annuncio scritto dal proprietario dell'appartamento, che può quindi vedere e chiudere dalla sua pagina.
     * 
     * @param Appartamento $appartamento con le stanze già caricate (altrimenti si caricano qui)
     * @return array{annunciAttivi: int, disponibile: bool, tipologie: array<string, array|null}>, stanze: array<int, array<string, array|null>>}
     */
    public function opzioni(Appartamento $appartamento): array 
    {
        $esistenti = Annuncio::visibili()
            ->where('appartamento_id', $appartamento->id)
            ->with('autore:id,nome,cognome')
            ->get();
        
        // Conflitto di ogni stanza, per stanza e per posto letto.
        $perStanza = [];

        foreach ($appartamento->stanze as $stanza) {
            $perStanza[$stanza->id] = [
                TipologiaAlloggio::Stanza->value => $this->valuta($esistenti, TipologiaAlloggio::Stanza, $stanza),
                // Un posto letto si offre solo in una stanza condivisa (regola della Request).
                TipologiaAlloggio::PostoLetto->value => $stanza->posti_letto < 2
                    ? ['messaggio' => 'Un posto letto si offre in una stanza con almeno 2 posti letto: questa va offera come Stanza.', 'annunci' => new Collection()]
                    : $this->valuta($esistenti, TipologiaAlloggio::PostoLetto, $stanza),
            ];
        }

        $tipologie = [
            TipologiaAlloggio::AppartamentoIntero->value => $this->valuta($esistenti, TipologiaAlloggio::AppartamentoIntero, null),
            TipologiaAlloggio::Stanza->value => $this->riassumi($perStanza, TipologiaAlloggio::Stanza->value, 'Tutte le stanze hanno già un annuncio attivo.'),
            TipologiaAlloggio::PostoLetto->value => $this->riassumi($perStanza, TipologiaAlloggio::PostoLetto->value, 'In nessuna stanza si può offrire un posto letto.'),
        ];

        return [
            'annunciAttivi' => $esistenti->count(),
            // Si può offrire qualcosa se almeno una tipologia non ha conflitti.
            'disponibile' => in_array(null, $tipologie, true),
            'tipologie' => array_map(fn (?array $conflitto) => $this->perJson($conflitto, $appartamento), $tipologie),
            'stanze' => array_map(
                fn (array $conflitti) => array_map(fn (?array $conflitto) => $this->perJson($conflitto, $appartamento), $conflitti),
                $perStanza 
            ),
        ];
    }

    /**
     * Applica le regole ad un annuncio che dovrebbe diventare attivo, dati gli annunci già attivi
     * sull'appartamento. Non fa query: per questo la usano sia il controllo di un singolo
     * annuncio sia opzioni(), che la richiama decine di volte con gli stessi dati.
     * 
     * @param Collection<int, Annuncio> $esistenti annunci attivi dell'appartamento (già senza quello che si sta rinnovando)
     * @param TipologiaAlloggio $tipologia
     * @param Stanza|null $stanza obbligatoria per stanza e posto letto
     * @return array{messaggio: string, annunci: Collection<int, Annuncio>}|null null se non ci sono conflitti
     */
    public function valuta(Collection $esistenti, TipologiaAlloggio $tipologia, ?Stanza $stanza): ?array
    {
        if ($esistenti->isEmpty()) {
            return null;
        }

        // 1) L'appartamento è già offerto per intero; nessuno altro annuncio è ammesso.
        $interi = $esistenti->where('tipologia', TipologiaAlloggio::AppartamentoIntero);

        if ($interi->isNotEmpty()) {
            return $this->conflittoCon("L'appartamento è già offerto per intero.", $interi);
        }

        // 2) Per offrire l'intero appartamento non deve esistere nessun altro annuncio attivo.
        // TODO: QUAL è LA DIFFERENZA FRA REGOLA 1) E REGOLA 2)?
        if ($tipologia === TipologiaAlloggio::AppartamentoIntero) {
            return $this->conflittoCon('Per offrire l\'intero appartamento non devono esserci altri annunci attivi sullo stesso appartamento.', $esistenti);
        }

        // Da qui in poi si offre una stanza o un posto letto: contano solo gli annunci su quella stanza.
        $suStanza = $esistenti->where('stanza_id', $stanza->id);

        // 3) Stanza offerta per intero: la stanza deve essere libera, anche dai posti letto.
        if ($tipologia === TipologiaAlloggio::Stanza && $suStanza->isNotEmpty()) {
            return $this->conflittoCon('Questa stanza ha già un annuncio attivo (per la stanza intera o per un suo posto letto).', $suStanza);
        }

        if ($tipologia === TipologiaAlloggio::PostoLetto) {
            // 4) La stanza è già offerta per intero.
            $stanzeIntere = $suStanza->where('tipologia', TIpologiaAlloggio::Stanza);

            if ($stanzeIntere->isNotEmpty()) {
                return $this->conflittoCon('Questa stanza è già offerta per intero.', $stanzeIntere);
            }

            // 5) I posti letto con un annuncio attivo non possono superare quelli della stanza.
            $postiLetto = $suStanza->where('tipologia', TipologiaAlloggio::PostoLetto);

            if ($postiLetto->count() >= $stanza->posti_letto) {
                return $this->conflittoCon('Tutti i posti letto di questa stanza hanno già un annuncio attivo.', $postiLetto);
            }
        }

        return null;
    }

    /**
     * Riassume il conflitto di una tipologia su tutto l'appartamento: è bloccata solo se lo è in 
     * ogni stanza. Con una sola stanza vale il suo messaggio; con più stanze un messaggio generico
     * e l'elenco degli annunci che bloccano.
     * 
     * @param array<int, array<string, array|null>> $perStanza conflitti per id di stanza e per tipologia
     * @param string $tipologia stanza o posto_letto
     * @param string $messaggioGenerico messaggio da usare quando le stanze sono più di una
     * @return array{messaggio: string, annunci: Collection<int, Annuncio>}|null
     */
    private function riassumi(array $perStanza, string $tipologia, string $messaggioGenerico): ?array
    {
        $conflitti = array_column($perStanza, $tipologia);

        // Basta una stanza libera perché la tipologia sia disponibile.
        if (count($conflitti) === 0 || in_array(null, $conflitti, true)) {
            return null;
        }

        if (count($conflitti) === 1) {
            return $conflitti[0];
        }

        $annunci = collect($conflitti)->flatMap(fn (array $conflitto) => $conflitto['annunci'])->unique('id')->values();

        return $this->conflittoCon($messaggioGenerico, new Collection($annunci->all()));
    }

    /**
     * Converte un conflitto in dati semplici per JSON: degli annunci tiene id, titolo, autore e se 
     * sono del proprietario dell'appartamento.
     * 
     * @param array{messaggio: string, annunci: Collection<int, Annuncio>}|null $conflitto
     * @param Appartamento $appartamento
     * @return array{messaggio: string, annunci: list<array<string, mixed>>}|null
     */
    private function perJson(?array $conflitto, Appartamento $appartamento): ?array
    {
        if ($conflitto === null) {
            return null;
        }

        return [
            'messaggio' => $conflitto['messaggio'],
            'annunci' => $conflitto['annunci']->unique('id')->map(fn (Annuncio $annuncio) => [
                'id' => $annuncio->id,
                'titolo' => $annuncio->titolo,
                'proprio' => (int) $annuncio->autore_id === (int) $appartamento->proprietario_id,
                'autore' => trim(($annuncio->autore?->nome ?? '') . ' ' . ($annuncio->autore?->cognome ?? '')),
            ])->values()->all(),
        ];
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
}
