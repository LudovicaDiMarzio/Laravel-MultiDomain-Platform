<?php

namespace App\View\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use App\Models\RentRoom\Stanza;
use App\Models\RentRoom\Utente;
use App\Services\RentRoom\CoesistenzaAnnunci;
use App\Services\RentRoom\RegoleCoerenza;
use App\Services\RentRoom\Violazione;
use Illuminate\Support\Collection;

/**
 * Prepara le scelte dei form di pubblicazione: cosa si può offrire su un appartamento e, per ciò che non
 * si può, perché. Non decide nulla da sola: per ogni scelta possibile costruisce un annuncio "candidato"
 * in memoria e lo sottopone alle stesse regole usate al momento della pubblicazione (CoesistenzaAnnunci
 * e RegoleCoerenza), così il form e il salvataggio non possono contraddirsi.
 *
 * Sta nella parte di presentazione perché il suo risultato serve solo alle viste (array e testi, pronti per
 * Blade o per @json), mentre i Services contengono soltanto regole di business. Non apre transazioni e non
 * salva nulla: il controllo vero resta quello di PubblicazioneAnnunci, dentro la transazione.
 *
 * I metodi perProprietario() e perStudente(), che leggono dal database, hanno un gemello (valutaPerProprietario() e 
 * valutaPerStudente()): i controller usano i primi (caricano i dati e li passano al gemello); il vantaggio dei 
 * secondi è che si possono provare con dati inventati, senza db (lavorano solo in memoria e si possono quindi 
 * provare con un test unitario).
 *
 * Un conflitto, nei risultati, è sempre {messaggio, annunci: [{id, titolo, proprio, autore}]}, oppure null
 * se la scelta è possibile. "proprio" indica un annuncio scritto da chi sta guardando il form (il proprietario
 * dell'appartamento, o lo studente), che può quindi aprire e chiudere dalle sue pagine.
 */
class ScelteAlloggio
{
    /**
     * @param CoesistenzaAnnunci $coesistenza regole D e A
     * @param RegoleCoerenza $coerenza regole C (qui serve per il posto letto in una stanza singola)
     */
    public function __construct(
        private readonly CoesistenzaAnnunci $coesistenza,
        private readonly RegoleCoerenza $coerenza,
    ) {
    }

    // ------------------------------------------------------------------
    // Form del proprietario
    // ------------------------------------------------------------------

    /**
     * Opzioni del form di offerta per un appartamento del proprietario.
     * Fa una sola query sugli annunci attivi dell'appartamento, poi valuta ogni scelta in memoria.
     * 
     * @param Appartamento $appartamento le stanze si caricano qui se mancano
     * @return array<string, mixed> vedi valutaPerProprietario()
     */
    public function perProprietario(Appartamento $appartamento): array
    {
        $appartamento->loadMissing('stanze');

        $attivi = Annuncio::attivi()
            ->diAppartamento($appartamento)
            ->with('autore:id,nome,cognome')
            ->get();

        return $this->valutaPerProprietario($appartamento, $attivi);
    }

    /**
     * Valuta le scelte del proprietario, dati gli annunci attivi dell'appartamento.
     *
     * Il risultato contiene:
     * - annunciAttivi: quanti annunci attivi ha l'appartamento;
     * - disponibile: false se non si può offrire più nulla;
     * - tipologie: per appartamento_intero, stanza e posto_letto, null se si può offrire, altrimenti il conflitto.
     *   "stanza" e "posto_letto" sono bloccati solo se lo sono tutte le stanze;
     * - stanze: per ogni id di stanza, il conflitto di "stanza" e di "posto_letto" (o null).
     *
     * @param  Appartamento  $appartamento  con le stanze già caricate
     * @param  Collection<int, Annuncio>  $attivi  gli annunci attivi dell'appartamento (con l'autore, per i nomi)
     * @return array{annunciAttivi: int, disponibile: bool, tipologie: array<string, array|null>, stanze: array<int, array<string, array|null>>}
     */
    public function valutaPerProprietario(Appartamento $appartamento, Collection $attivi): array
    {
        $riferimento = (int) $appartamento->proprietario_id;

        $perStanza = [];

        // Passiamo in rassegna tutte le possibili scelte, richiamando ogni volta valutaOfferta per valutarle.
        foreach ($appartamento->stanze as $stanza) {
            $perStanza[$stanza->id] = [
                TipologiaAlloggio::Stanza->value => $this->vista(
                    $this->valutaOfferta($appartamento, TipologiaAlloggio::Stanza, $stanza, $attivi), $riferimento
                ),
                TipologiaAlloggio::PostoLetto->value => $this->vista(
                    $this->valutaOfferta($appartamento, TipologiaAlloggio::PostoLetto, $stanza, $attivi), $riferimento
                ),
            ];
        }

        $tipologie = [
            TipologiaAlloggio::AppartamentoIntero->value => $this->vista(
                $this->valutaOfferta($appartamento, TipologiaAlloggio::AppartamentoIntero, null, $attivi), $riferimento
            ),
            TipologiaAlloggio::Stanza->value => $this->riassumi($perStanza, TipologiaAlloggio::Stanza->value, 'tutte_le_stanze_occupate'),
            TipologiaAlloggio::PostoLetto->value => $this->riassumi($perStanza, TipologiaAlloggio::PostoLetto->value, 'nessun_posto_letto'),
        ];

        return [
            'annunciAttivi' => $attivi->count(),
            // Si può offrire qualcosa se almeno una tipologia non ha conflitti.
            'disponibile' => in_array(null, $tipologie, true), // cerca un valore null (= nessun conflitto) in 'tipologie'
            'tipologie' => $tipologie,
            'stanze' => $perStanza,
        ];
    }

    // ------------------------------------------------------------------
    // Form dello studente
    // ------------------------------------------------------------------

    /**
     * Il limite che vale per tutto il form dello studente, prima ancora di scegliere la stanza (già un
     * Cercasi o un Subentro aperto, tipi incompatibili, annunci per un altro appartamento).
     *
     * @param  Utente  $autore
     * @param  TipoAnnuncio  $tipo  il tipo che sta per pubblicare
     * @param  Appartamento|null  $appartamento  se c'è, controlla anche gli annunci per un altro appartamento
     * @return array{messaggio: string, annunci: list<array<string, mixed>>}|null  null se si può procedere
     */
    public function bloccoGenerale(Utente $autore, TipoAnnuncio $tipo, ?Appartamento $appartamento = null): ?array
    {
        $candidato = new Annuncio();
        $candidato->tipo = $tipo;
        $candidato->appartamento_id = $appartamento?->id;

        return $this->vista($this->coesistenza->perAutore($candidato, $this->apertiDi($autore)), (int) $autore->id);
    }

    /**
     * Scelte del form di Cercasi coinquilino o Subentro per un appartamento: legge dal database gli annunci
     * aperti dello studente e quelli attivi dell'appartamento.
     *
     * @param  Utente  $autore
     * @param  TipoAnnuncio  $tipo  coinquilino o subentro
     * @param  Appartamento  $appartamento  le stanze si caricano qui se mancano
     * @return array{alloggi: Collection, bloccate: Collection, avvertite: Collection}  vedi valutaPerStudente()
     */
    public function perStudente(Utente $autore, TipoAnnuncio $tipo, Appartamento $appartamento): array
    {
        $appartamento->loadMissing('stanze');

        return $this->valutaPerStudente(
            (int) $autore->id,
            $tipo,
            $appartamento,
            $this->apertiDi($autore),
            Annuncio::attivi()->diAppartamento($appartamento)->get()
        );
    }

    /**
     * Prepara le voci del menu "Cosa offri": una per ogni stanza intera e una per ogni posto letto delle stanze
     * condivise. Ogni voce può essere:
     * - bloccata: lo studente ha già un annuncio che lo impedisce (regole A), la voce è disabilitata;
     * - con avviso: è selezionabile, ma c'è già un annuncio attivo di altri sullo stesso alloggio (regole D).
     *   Non blocca: il proprietario dovrà chiuderlo all'approvazione. Per riservatezza l'avviso non elenca
     *   gli annunci, quindi non dice di chi sono.
     *
     * Il risultato contiene quattro insiemi:
     * - alloggi: le voci raggruppate (Stanza intera, Posto letto), ognuna con valore, etichetta, blocco e avviso;
     * - bloccate: i motivi dei blocchi, raggruppati per causa (vedi raggruppaPerCausa());
     * - avvertite: lo stesso per gli avvisi;
     * - bloccoTotale: se TUTTE le voci sono bloccate, il form non serve: è il motivo (un solo messaggio e gli
     *   annunci da chiudere) da mostrare al suo posto; altrimenti null.
     *
     * @param  int  $autoreId  lo studente che pubblica
     * @param  TipoAnnuncio  $tipo  coinquilino o subentro
     * @param  Appartamento  $appartamento  con le stanze già caricate
     * @param  Collection<int, Annuncio>  $aperti  gli annunci aperti dello studente (con la stanza)
     * @param  Collection<int, Annuncio>  $attivi  gli annunci attivi dell'appartamento
     * @return array{alloggi: Collection, bloccate: Collection, avvertite: Collection}
     */
    public function valutaPerStudente(
        int $autoreId,
        TipoAnnuncio $tipo,
        Appartamento $appartamento,
        Collection $aperti,
        Collection $attivi
    ): array {
        $voci = collect();

        foreach ($appartamento->stanze as $stanza) {
            $descrizione = "{$stanza->nome} - {$stanza->posti_letto} " . ($stanza->posti_letto == 1 ? 'posto letto' : 'posti letto');

            // Una stanza intera si offre sempre; un posto letto solo in una stanza condivisa (almeno 2 posti).
            $tipologie = [TipologiaAlloggio::Stanza->value => 'Stanza intera'];

            if ($stanza->posti_letto >= 2) {
                $tipologie[TipologiaAlloggio::PostoLetto->value] = 'Posto letto';
            }

            foreach ($tipologie as $valore => $gruppo) {
                $candidato = $this->candidato($appartamento, $tipo, TipologiaAlloggio::from($valore), $stanza);

                $blocco = $this->vista($this->coesistenza->perAutore($candidato, $aperti), $autoreId);

                $voci->push([
                    'gruppo' => $gruppo,
                    'valore' => "{$valore}:{$stanza->id}",
                    'etichetta' => $descrizione,
                    'titolo' => "{$stanza->nome} (" . mb_strtolower($gruppo) . ')',
                    'blocco' => $blocco,
                    // L'avviso ha senso solo se la voce è selezionabile.
                    'avviso' => $blocco === null
                        ? $this->vista($this->coesistenza->perAlloggio($candidato, $attivi), $autoreId, conAnnunci: false)
                        : null,
                ]);
            }
        }

        // I motivi si mostrano sotto il menu: per ogni voce interessata, il titolo e il conflitto.
        $comeMotivo = fn (string $chiave) => $voci
            ->filter(fn (array $voce) => $voce[$chiave] !== null)
            ->map(fn (array $voce) => ['titolo' => $voce['titolo'], 'conflitto' => $voce[$chiave]])
            ->values();

        $bloccate = $this->raggruppaPerCausa($comeMotivo('blocco'), $voci->count());

        return [
            'alloggi' => $voci->groupBy('gruppo'),
            'bloccate' => $bloccate,
            'avvertite' => $this->raggruppaPerCausa($comeMotivo('avviso'), $voci->count()),
            // Se ogni voce è bloccata non c'è nulla da scegliere: al posto del form si mostra il motivo.
            'bloccoTotale' => $voci->isNotEmpty() && $voci->every(fn (array $voce) => $voce['blocco'] !== null)
                ? $this->riassumiBlocchi($bloccate)
                : null,
        ];
    }

    // ------------------------------------------------------------------
    // Raggruppamento dei motivi
    // ------------------------------------------------------------------

    /**
     * Raggruppa i motivi per causa: più voci bloccate (o avvertite) dallo stesso fatto, cioè con lo stesso
     * messaggio, diventano un solo motivo che le elenca. Senza, lo stesso testo comparirebbe una volta per ogni
     * stanza. Gli annunci in conflitto dei gruppi si uniscono, senza ripetizioni.
     *
     * @param  Collection<int, array{titolo: string, conflitto: array}>  $motivi  un motivo per ogni voce
     * @param  int  $vociTotali  quante voci ha il menu: se un gruppo le copre tutte, "tutte" è vero e la vista
     *                           può mostrare il messaggio una volta sola, senza elencare i titoli
     * @return Collection<int, array{titoli: list<string>, tutte: bool, conflitto: array{messaggio: string, annunci: list<array<string, mixed>>}}>
     */
    private function raggruppaPerCausa(Collection $motivi, int $vociTotali): Collection
    {
        return $motivi
            ->groupBy(fn (array $motivo) => $motivo['conflitto']['messaggio'])
            ->map(fn (Collection $gruppo) => [
                'titoli' => $gruppo->pluck('titolo')->all(),
                'tutte' => $gruppo->count() === $vociTotali,
                'conflitto' => [
                    'messaggio' => $gruppo->first()['conflitto']['messaggio'],
                    'annunci' => $gruppo->flatMap(fn (array $motivo) => $motivo['conflitto']['annunci'])
                        ->unique('id')
                        ->values()
                        ->all(),
                ],
            ])
            ->values();
    }

    /**
     * Il motivo unico da mostrare quando ogni voce è bloccata: se la causa è una sola è il suo messaggio; con più
     * cause un messaggio generico. In entrambi i casi, gli annunci da chiudere sono quelli di tutte le cause.
     *
     * @param  Collection<int, array{titoli: list<string>, tutte: bool, conflitto: array}>  $cause  da raggruppaPerCausa()
     * @return array{messaggio: string, annunci: list<array<string, mixed>>}
     */
    private function riassumiBlocchi(Collection $cause): array
    {
        if ($cause->count() === 1) {
            return $cause->first()['conflitto'];
        }

        return [
            'messaggio' => trans('rentroom.scelte.nessuna_scelta_possibile', [], 'it'),
            'annunci' => $cause->flatMap(fn (array $causa) => $causa['conflitto']['annunci'])->unique('id')->values()->all(),
        ];
    }

    /**
     * Per il form del proprietario: se nessun appartamento permette più di offrire qualcosa, il motivo da
     * mostrare al posto del form (un messaggio e gli annunci che occupano gli alloggi); altrimenti null.
     *
     * @param  array<int, array<string, mixed>>  $opzioni  il risultato di perProprietario() per ogni appartamento
     * @return array{messaggio: string, annunci: list<array<string, mixed>>}|null
     */
    public function bloccoProprietario(array $opzioni): ?array
    {
        if ($opzioni === [] || in_array(true, array_column($opzioni, 'disponibile'), true)) {
            return null;
        }

        $annunci = collect($opzioni)
            ->flatMap(fn (array $appartamento) => collect($appartamento['tipologie'])->filter()->pluck('annunci')->flatten(1))
            ->unique('id')
            ->values()
            ->all();

        return [
            'messaggio' => trans('rentroom.scelte.nessuna_offerta_possibile', [], 'it'),
            'annunci' => $annunci,
        ];
    }

    // ------------------------------------------------------------------
    // Supporto
    // ------------------------------------------------------------------

    /**
     * Valuta una scelta di offerta: prima la coerenza (es. posto letto in una stanza singola),
     * poi la disponibilità rispetto agli annunci attivi.
     *
     * @param  Appartamento  $appartamento
     * @param  TipologiaAlloggio  $tipologia
     * @param  Stanza|null  $stanza  per stanza e posto letto
     * @param  Collection<int, Annuncio>  $attivi
     * @return Violazione|null
     */
    private function valutaOfferta(Appartamento $appartamento, TipologiaAlloggio $tipologia, ?Stanza $stanza, Collection $attivi): ?Violazione
    {
        $candidato = $this->candidato($appartamento, TipoAnnuncio::OffertaAlloggio, $tipologia, $stanza);

        return $this->coerenza->verifica($candidato)
            ?? $this->coesistenza->perAlloggio($candidato, $attivi);
    }

    /**
     * Un annuncio in memoria che rappresenta la scelta da valutare. Non è salvato e non ha id, quindi
     * non coincide con nessun annuncio esistente. La stanza è già "caricata", come chiedono le regole.
     *
     * @param  Appartamento  $appartamento
     * @param  TipoAnnuncio  $tipo
     * @param  TipologiaAlloggio  $tipologia
     * @param  Stanza|null  $stanza
     * @return Annuncio
     */
    private function candidato(Appartamento $appartamento, TipoAnnuncio $tipo, TipologiaAlloggio $tipologia, ?Stanza $stanza): Annuncio
    {
        $candidato = new Annuncio(); // non viene mai salvato e non ha un id (gli si assegnano solo i dati che interessano alle regole)
        $candidato->tipo = $tipo;
        $candidato->tipologia = $tipologia;
        $candidato->appartamento_id = $appartamento->id;
        $candidato->stanza_id = $stanza?->id;
        $candidato->setRelation('stanza', $stanza);

        return $candidato;
    }

    /**
     * Riassume il conflitto di una tipologia su tutto l'appartamento: è bloccata solo se lo è in ogni stanza.
     * Con una sola stanza vale il suo conflitto; con più stanze un messaggio generico e l'elenco degli
     * annunci che bloccano.
     *
     * @param  array<int, array<string, array|null>>  $perStanza  conflitti (già in forma di vista) per id di stanza e tipologia
     * @param  string  $tipologia  stanza o posto_letto
     * @param  string  $chiaveMessaggio  chiave del messaggio generico nella sezione "scelte" di lang/it/rentroom.php
     * @return array{messaggio: string, annunci: list<array<string, mixed>>}|null
     */
    private function riassumi(array $perStanza, string $tipologia, string $chiaveMessaggio): ?array
    {
        $conflitti = array_column($perStanza, $tipologia);

        // Basta una stanza libera perché la tipologia sia disponibile.
        if (count($conflitti) === 0 || in_array(null, $conflitti, true)) {
            return null;
        }

        if (count($conflitti) === 1) {
            return $conflitti[0];
        }

        return [
            'messaggio' => trans('rentroom.scelte.' . $chiaveMessaggio, [], 'it'),
            'annunci' => collect($conflitti)->flatMap(fn (array $conflitto) => $conflitto['annunci'])->unique('id')->values()->all(),
        ];
    }

    /**
     * Converte una violazione in dati semplici per le viste.
     *
     * @param  Violazione|null  $violazione
     * @param  int  $riferimentoId  l'utente che guarda il form: gli annunci suoi sono "propri"
     * @param  bool  $conAnnunci  false per non rivelare gli annunci in conflitto (avvisi sugli annunci di altri)
     * @return array{messaggio: string, annunci: list<array<string, mixed>>}|null
     */
    private function vista(?Violazione $violazione, int $riferimentoId, bool $conAnnunci = true): ?array
    {
        if ($violazione === null) {
            return null;
        }

        return [
            'messaggio' => $violazione->messaggio(),
            'annunci' => ! $conAnnunci ? [] : $violazione->annunci->unique('id')->map(fn (Annuncio $annuncio) => [
                'id' => $annuncio->id,
                'titolo' => $annuncio->titolo,
                'proprio' => (int) $annuncio->autore_id === $riferimentoId,
                // Il nome c'è solo se l'autore è stato caricato: la vista non deve far partire altre query.
                'autore' => $annuncio->relationLoaded('autore') && $annuncio->autore !== null
                    ? trim($annuncio->autore->nome . ' ' . $annuncio->autore->cognome)
                    : '',
            ])->values()->all(),
        ];
    }

    /**
     * Gli annunci aperti di uno studente, su qualunque appartamento, con la stanza (serve la capienza).
     *
     * @param  Utente  $autore
     * @return Collection<int, Annuncio>
     */
    private function apertiDi(Utente $autore): Collection
    {
        return Annuncio::aperti()->diAutore($autore)->with('stanza')->get();
    }
}