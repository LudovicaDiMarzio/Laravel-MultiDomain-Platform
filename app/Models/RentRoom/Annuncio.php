<?php

namespace App\Models\RentRoom;

use App\Models\RentRoom\Enums\StatoAnnuncio;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Annuncio pubblicato su RentRoom: una sola tabella per tutti i tipi (vedi enum TipoAnnuncio).
 * Riguarda sempre una sola unità affittabile: l'appartamento intero, una stanza o un posto
 * letto (vedi enum TipologiaAlloggio). Nelle ricerche non ha un appartamento.
 * 
 * Il Model conosce le proprie condizioni temporali (scaduto, attivo, aperto, in corso) e le proprie
 * transizioni di stato. Non decide se un'operazione sia autorizzata (compito della Policy) né se le 
 * regole di business siano rispettate (compito delle classi di regole): chi chiama una transazione 
 * ha già fatto questi controlli e salva.
 * 
 * Tre insiemi, ciascuno con il suo scope (SQL) ed il suo predicato (PHP), da tenere allineati:
 * - in corso: stato attivo o in approvazione, anche se scaduto;
 * - aperto: in corso e non scaduto;
 * - attivo: stato attivo e non scaduto.
 * 
 * Gli scope nelLuogo, nelPrezzo, disponibileEntro, vicinoAPolo e ordinaPer sono i filtri del catalogo;
 * nelleTipologie, piuRecentiDi e ordinaRichiestePer sono quelli della bacheca delle richieste.
 */
class Annuncio extends Model
{
    use HasFactory;

    /**
     * Durata in giorni di un annuncio, dalla pubblicazione, dall'approvazione o dall'ultimo rinnovo.
     */
    public const DURATA_GIORNI = 30;

    /**
     * Ordimenti possibili del catalogo (li usano la Form Request, per validare, e scopeOrdinaPer()).
     * "vicinanza" ha senso solo quando si è scelto un polo.
     * 
     * @var list<string>
     */
    public const ORDINAMENTI = ['recenti', 'prezzo_asc', 'prezzo_desc', 'vicinanza'];
    
    /**
     * Ordinamenti possibili della bacheca delle richieste (li usano la Form Request e scopeOrdinaRichiestePer()).
     * "disponibilita": prima chi cerca subito, poi chi cerca per le date più vicine.
     * 
     * @var list<string>
     */
    public const ORDINAMENTI_RICHIESTE = ['recenti', 'disponibilita'];

    /**
     * Opzioni del filtro di disponibilità del catalogo: chiave => giorni da oggi.
     * "subito" (0 giorni) significa già disponibile; le altre includono anche gli annunci già disponibili.
     * 
     * @var array<string, int> 
     */
    public const DISPONIBILITA_FILTRI = ['subito' => 0, '30_giorni' => 30, '3_mesi' => 90];

    /**
     * Fasce di prezzo mensile del filtro del catalogo: chiave => [da, a]. La chiave è quella che viaggia
     * nell'indirizzo della pagina (?fasce[]=da_250). "da" è compreso e "a" è escluso: "Da 250 a 350 €"
     * contiene 250 ma non 350, che appartiene alla fascia successiva, così ogni prezzo cade in una sola fascia.
     * L'ultima fascia non ha limite ("a" = null). Per cambiare le fasce basta modificare questo elenco:
     * filtro, validazione ed etichette seguono da soli.
     *
     * @var array<string, array{0: int, 1: int|null}>
     */
    public const FASCE_PREZZO = [
        'sotto_250' => [0, 250],
        'da_250' => [250, 350],
        'da_350' => [350, 450],
        'da_450' => [450, 600],
        'da_600' => [600, null],
    ];

    protected $connection = 'rentroom';
    protected $table = 'annunci';

    /**
     * Valori predefiniti di un annuncio nuovo, coerenti con quelli della tabella.
     * Nota: chi crea un annuncio imposta sempre lo stato in modo esplicito (PubblicazioneAnnunci),
     * perché dipende dal tipo.
     * 
     * @var array<string, mixed>
     */
    protected $attributes = [
        'stato' => 'attivo',
    ];

    /**
     * Campi compilabili in blocco. Restano fuori quelli che imposta il sistema: autore_id
     * (l'utente loggato), stato e scade_il. Appartamento, stanza e polo preferito arrivano dal form:
     * la Form Request controlla che esistano e che siano coerenti.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tipo',
        'appartamento_id',
        'stanza_id',
        'tipologia',
        'titolo',
        'descrizione',
        'prezzo_mensile',
        'spese_incluse',
        'deposito_cauzionale',
        'disponibile_dal',
        'coinquilini_presenti',
        'polo_preferito_id',
    ];

    /**
     * Le colonne enum diventano oggetti enum, le date oggetti Carbon.
     * 
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoAnnuncio::class,
            'stato' => StatoAnnuncio::class,
            'tipologia' => TipologiaAlloggio::class,
            'prezzo_mensile' => 'integer',
            'spese_incluse' => 'boolean',
            'deposito_cauzionale' => 'integer',
            'disponibile_dal' => 'date',
            'coinquilini_presenti' => 'integer',
            'scade_il' => 'date',
        ];
    }

    // ------------------------------------------------------------------
    // Relazioni
    // ------------------------------------------------------------------

    /**
     * L'utente che ha pubblicato l'annuncio.
     * 
     * @return BelongsTo<Utente, $this>
     */
    public function autore(): BelongsTo
    {
        return $this->belongsTo(Utente::class, 'autore_id');
    }

    /**
     * L'appartamento a cui si riferisce l'annuncio (vuoto per "ricerca_alloggio").
     * 
     * @return BelongsTo<Appartamento, $this>
     */
    public function appartamento(): BelongsTo
    {
        return $this->belongsTo(Appartamento::class);
    }

    /**
     * La stanza offerta, se l'annuncio riguarda una stanza o un posto letto.
     * 
     * @return BelongsTo<Stanza, $this>
     */
    public function stanza(): BelongsTo
    {
        return $this->belongsTo(Stanza::class);
    }

    /**
     * Solo per "ricerca_alloggio": il polo vicino al quale si vorrebbe abitare.
     * 
     * @return BelongsTo<PoloUniversitario, $this>
     */
    public function poloPreferito(): BelongsTo
    {
        return $this->belongsTo(PoloUniversitario::class, 'polo_preferito_id');
    }

    // ------------------------------------------------------------------
    // Predicati (la definizione in PHP degli insiemi; gli scope sono la versione SQL)
    // ------------------------------------------------------------------

    /**
     * Indica se la data di scadenza è passata. L'ultimo giorno indicato, l'annuncio è ancora valido.
     * Una bozza non ancora salvata non ha scadenza e non è scaduta.
     * 
     * @return bool
     */
    public function isScaduto(): bool
    {
        return $this->scade_il !== null && $this->scade_il->isBefore(today());
    }

    /**
     * Indica se l'annuncio è in corso: stato attivo o in approvazione, anche se scaduto.
     * 
     * @return bool
     */
    public function isInCorso(): bool 
    {
        return in_array($this->stato, StatoAnnuncio::inCorso(), true);
    }

    /**
     * Indica se l'annuncio è aperto: in corso e non scaduto.
     * 
     * @return bool
     */
    public function isAperto(): bool 
    {
        return $this->isInCorso() && ! $this->isScaduto();
    }

    /**
     * Indica se l'annuncio è attivo: stato attivo e non scaduto.
     * 
     * @return bool
     */
    public function isAttivo(): bool 
    {
        return $this->stato === StatoAnnuncio::Attivo && ! $this->isScaduto();
    }

    /**
     * Indica se l'alloggio (offerto o cercato) è disponibile da subito: nessuna data indicata, oppure data
     * già arrivata. È la stessa regola di scopeDisponibileEntro(0).
     * 
     * @return bool
     */
    public function isDisponibileSubito(): bool
    {
        return $this->disponibile_dal === null || $this->disponibile_dal->lte(today());
    }

    // ------------------------------------------------------------------
    // Transizioni di stato (nessun controllo di permessi o di regole: li fa chi chiama)
    // ------------------------------------------------------------------

    /**
     * Chiude l'annuncio: non è più visibile e non occupa più l'alloggio. Stato finale.
     * 
     * @return void
     */
    public function chiudi(): void 
    {
        $this->stato = StatoAnnuncio::Chiuso;
    }

    /**
     * Rifiuta l'annuncio (non approvato dal proprietario dell'appartamento). Stato finale.
     * 
     * @return void
     */
    public function rifiuta(): void
    {
        $this->stato = StatoAnnuncio::Rifiutato;
    }

    /**
     * Rende attivo l'annuncio e fa partire la durata da oggi (approvazione).
     * 
     * @return void
     */
    public function attiva(): void 
    {
        $this->stato = StatoAnnuncio::Attivo;
        $this->scade_il = today()->addDays(self::DURATA_GIORNI);
    }

    /**
     * Prolunga la scadenza: la durata riparte da oggi (rinnovo). Non cambia lo stato.
     * 
     * @return void
     */
    public function prolunga(): void
    {
        $this->scade_il = today()->addDays(self::DURATA_GIORNI);
    }

    // ------------------------------------------------------------------
    // Scope (la definizione SQL degli insiemi e filtri riutilizzabili)
    // Nota: un metodo che inizia con 'scope' diventa una condizione riutilizzabile: Laravel toglie il
    // prefisso e lo rende chiamabile sulla query (es. Annuncio::attivi()->get()).
    // ------------------------------------------------------------------

    /**
     * Annunci attivi: stato attivo e non scaduti.
     * 
     * @param Builder<Annuncio> $query
     * @return void
     */
    public function scopeAttivi(Builder $query): void 
    {
        $query->where('stato', StatoAnnuncio::Attivo->value)
            ->where('scade_il', '>=', today()->toDateString());
    }

    /**
     * Annunci aperti: in corso (attivi o in approvazione) e non scaduti.
     * 
     * @param Builder<Annuncio> $query
     * @return void
     */
    public function scopeAperti(Builder $query): void 
    {
        $query->whereIn('stato', array_map(fn (StatoAnnuncio $stato) => $stato->value, StatoAnnuncio::inCorso()))
            ->where('scade_il', '>=', today()->toDateString());
    }

    /**
     * Annunci che riguardano un appartamento.
     * 
     * @param Builder<Annuncio> $query
     * @param Appartamento|int $appartamento l'appartamento o il suo id
     * @return void
     */
    public function scopeDiAppartamento(Builder $query, Appartamento|int $appartamento): void
    {
        $query->where('appartamento_id', $appartamento instanceof Appartamento ? $appartamento->id : $appartamento);
    }

    /**
     * Annunci pubblicati da un utente.
     * 
     * @param Builder<Annuncio> $query
     * @param Utente|int $autore l'utente o il suo id
     * @return void
     */
    public function scopeDiAutore(Builder $query, Utente|int $autore): void
    {
        $query->where('autore_id', $autore instanceof Utente ? $autore->id : $autore);
    }

    /**
     * Annunci in attesa di approvazione da parte di un proprietario: in approvazione, non scaduti, 
     * su appartamenti suoi.
     * 
     * @param Builder<Annuncio> $query
     * @param Utente $proprietario
     * @return void
     */
    public function scopeDaApprovarePer(Builder $query, Utente $proprietario): void
    {
        $query->aperti()
            ->where('stato', StatoAnnuncio::InApprovazione->value)
            ->whereHas('appartamento', fn (Builder $appartamento) => $appartamento->where('proprietario_id', $proprietario->id));
    }

    /**
     * Annunci che offrono un alloggio (offerte, coinquilini, subentri).
     * Nei Controller si usa Annuncio::conAlloggio()->get()
     * 
     * @param Builder<Annuncio> $query
     * @return void
     */
    public function scopeConAlloggio(Builder $query): void
    {
        // Produce WHERE tipo IN ('offerta_alloggio', 'ricerca_coinquilino', 'subentro')
        $query->whereIn('tipo', array_map(
            fn (TipoAnnuncio $tipo) => $tipo->value,
            TipoAnnuncio::conAlloggio()
        ));
    }

    /**
     * Annunci di chi cerca un alloggio.
     * Nei Controller si usa Annuncio::ricerche()->get()
     * 
     * @param Builder<Annuncio> $query
     * @return void
     */
    public function scopeRicerche(Builder $query): void 
    {
        $query->where('tipo', TipoAnnuncio::RicercaAlloggio->value);
    }

    // ------------------------------------------------------------------
    // Filtri del catalogo (Annuncio::attivi()->conAlloggio()->nelLuogo(...)->...)
    // Ognuno è un pezzo di query riutilizzabile; il controller li compone solo per i filtri scelti.
    // ------------------------------------------------------------------

    /**
     * Annunci il cui appartamento è nel luogo cercato: il testo libero si cerca nella città e nella zona
     * (es. "aquila", "pettino").
     * 
     * @param Builder<Annuncio> $query
     * @param string|null $dove testo libero; vuoto = nessun filtro
     * @return void
     */
    public function scopeNelLuogo(Builder $query, ?string $dove): void
    {
        if ($dove === null) {
            return;
        }

        // addcslashes: % e _ digitati dall'utente valgono come lettere, non come jolly di LIKE.
        $testo = '%' . addcslashes($dove, '%_\\') . '%';

        $query->whereHas('appartamento', fn (Builder $appartamento) => $appartamento
            ->where(fn (Builder $luogo) => $luogo->where('citta', 'like', $testo)->orWhere('zona', 'like', $testo)));
    }

    /**
     * Testo di una fascia di prezzo da mostrare all'utente ("Da 250 a 350 €"), ricavato dagli estremi:
     * non va riscritto se cambiano le fasce. Lo usano la barra di ricerca e la colonna dei filtri.
     * 
     * @param string $chiave una chiave di self::FASCE_PREZZO
     * @return string
     */
    public static function etichettaFascia(string $chiave): string
    {
        [$da, $a] = self::FASCE_PREZZO[$chiave];

        return match (true) {
            $da === 0 => "Meno di {$a} €",
            $a === null => "Da {$da} € in su",
            default => "Da {$da} a {$a} €",
        };
    }

    /**
     * Annunci con il prezzo dentro almeno una delle fasce scelte (le fasce si sommano tra loro).
     * Gli annunci senza prezzo non compaiono quando si filtra per prezzo.
     * 
     * @param Builder<Annuncio> $query
     * @param list<string> $fasce chiavi di self::FASCE_PREZZO; vuoto = nessun filtro
     * @return void
     */
    public function scopeNelPrezzo(Builder $query, array $fasce = []): void
    {
        if ($fasce === []) {
            return;
        }

        // Un unico gruppo tra parentesi: (fascia1 OR fascia2 ...) AND il resto della query.
        $query->where(function (Builder $gruppo) use ($fasce) {
            foreach ($fasce as $chiave) {
                [$da, $a] = self::FASCE_PREZZO[$chiave];

                $gruppo->orWhere(function (Builder $intervallo) use ($da, $a) {
                    $intervallo->where('prezzo_mensile', '>=', $da);

                    if ($a !== null) {
                        $intervallo->where('prezzo_mensile', '<', $a);
                    }
                });
            }
        });
    }

    /**
     * Annunci disponibili entro un certo numero di giorni da oggi. Senza data di disponibilità l'alloggio
     * si considera disponibile subito.
     * 
     * @param Builder<Annuncio> $query
     * @param int $giorni 0 = già disponibile
     * @return void
     */
    public function scopeDisponibileEntro(Builder $query, int $giorni): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('disponibile_dal')
            ->orWhere('disponibile_dal', '<=', today()->addDays($giorni)->toDateString()));
    }

    /**
     * Annunci il cui appartamento è vicino al polo (entro PoloUniversitario::RAGGIO_VICINANZA_KM).
     * Il calcolo della distanza è nell'Appartamento.
     * 
     * @param Builder<Annuncio> $query
     * @param PoloUniversitario $polo
     * @return void
     */
    public function scopeVicinoAPolo(Builder $query, PoloUniversitario $polo): void
    {
        $query->whereHas('appartamento', fn (Builder $appartamento) => $appartamento
            ->entroKmDa($polo, PoloUniversitario::RAGGIO_VICINANZA_KM));
    }

    /**
     * Ordina gli annunci. A parità di criterio, i più recenti vengono prima (così l'ordine è stabile).
     * 
     * @param Builder<Annuncio> $query
     * @param string $ordine uno dei valori di self::ORDINAMENTI; un valore sconosciuto vale "recenti"
     * @param PoloUniversitario|null $polo serve solo per "vicinanza"; senza polo l'ordine è "recenti"
     * @return void
     */
    public function scopeOrdinaPer(Builder $query, string $ordine, ?PoloUniversitario $polo = null): void
    {
        if ($ordine === 'vicinanza' && $polo !== null) {
            // La distanza dell'appartamento dell'annuncio, calcolata con una sottoquery solo per ordinare.
            [$distanza, $valori] = Appartamento::espressioneDistanzaKm($polo);

            $query->orderByRaw(
                "(SELECT {$distanza} FROM appartamenti WHERE appartamenti.id = annunci.appartamento_id) ASC",
                $valori
            );
        } elseif ($ordine === 'prezzo_asc' || $ordine === 'prezzo_desc') {
            // Prima gli annunci con prezzo, poi quelli senza, in entrambe le direzioni.
            $query->orderByRaw('prezzo_mensile IS NULL')
                ->orderBy('prezzo_mensile', $ordine === 'prezzo_asc' ? 'asc' : 'desc');
        }

        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    // ------------------------------------------------------------------
    // Filtri della bacheca delle richieste (Annuncio::attivi()->ricerche()->nelleTipologie(...)->...)
    // ------------------------------------------------------------------

    /**
     * Richieste che andrebbero bene per una delle tipologie scelte. Chi non ha identificato una tipologia
     * ("nessuna preferenza") accetta qualsiasi alloggio, quindi compare sempre.
     * 
     * @param Builder<Annuncio> $query
     * @param list<string> $tipologie valori di TipologiaAlloggio; vuoto = nessun filtro
     * @return void
     */
    public function scopeNelleTipologie(Builder $query, array $tipologie = []): void 
    {
        if ($tipologie === []) {
            return;
        }

        $query->where(fn (Builder $gruppo) => $gruppo
            ->whereIn('tipologia', $tipologie)
            ->orWhereNull('tipologia'));
    }

    /**
     * Annunci che nell'ordine "più recenti prima" vengono prima di quello indicato. Contarli dice in quale
     * pagina dell'elenco si trova l'annuncio. Stesso ordine di scopeOrdinaRichiestePer(): data di creazione, poi id.
     * 
     * @param Builder<Annuncio> $query
     * @param Annuncio $annuncio
     * @return void
     */
    public function scopePiuRecentiDi(Builder $query, Annuncio $annuncio): void
    {
        $query->where(fn (Builder $gruppo) => $gruppo
            ->where('created_at', '>', $annuncio->created_at)
            ->orWhere(fn (Builder $pari) => $pari
                ->where('created_at', $annuncio->created_at)
                ->where('id', '>', $annuncio->id)));
    }

    /**
     * Ordina le richieste. A parità di criterio, le più recenti vengono prima (così l'ordine è stabile).
     * 
     * @param Builder<Annuncio> $query
     * @param string $ordine uno dei valori di self::ORDINAMENTI_RICHIESTE; un valore sconosciuto vale "recenti"
     * @return void
     */
    public function scopeOrdinaRichiestePer(Builder $query, string $ordine): void
    {
        if ($ordine === 'disponibilita') {
            // Senza data = subito: "disponibile_dal IS NOT NULL" vale 0 per quelle e 1 per le altre, quindi vengono prima.
            // Le date già passate sono le più basse, perciò seguono subito dopo.
            $query->orderByRaw('disponibile_dal IS NOT NULL')
                ->orderBy('disponibile_dal');
        }

        $query->orderByDesc('created_at')->orderByDesc('id');
    }
}