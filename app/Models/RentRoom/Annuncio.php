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
 * regole di business siano rispettate (compito delle classi di regole): chi chiama una transiazione 
 * ha già fatto questi controlli.
 * 
 * Tre insiemi, ciascuno con il suo scope (SQL) ed il suo predicato (PHP), da tenere allineati:
 * - in corso: stato attivo o in approvazione, anche se scaduto;
 * - aperto: in corso e non scaduto;
 * - attivo: stato attivo e non scaduto.
 */
class Annuncio extends Model
{
    use HasFactory;

    /**
     * Durata in giorni di un annuncio, dalla pubblicazione, dall'approvazione o dall'ultimo rinnovo.
     */
    public const DURATA_GIORNI = 30;
    
    protected $connection = 'rentroom';
    protected $table = 'annunci';

    /**
     * Valori predefiniti di un annuncio nuovo, coerenti con quelli della tabella.
     * Nota: chi crea un annuncio imposta sempre lo stato in modo esplicito (PubblicazioneAnnunci),
     * perché dispende dal tipo.
     * 
     * @var array<string, mixed>
     */
    protected $attributes = [
        'stato' => 'attivo',
    ];

    /**
     * Campi compilabili in blocco. Restano fuori quelli che imposta il sistema: autore_id
     * (l'utente loggato), stato e scade_il. Appartamento, stanza e polo arrivano dal form:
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
     * Le colonne enum diventano oggetti enum, le date ogetti Carbon.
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
        //$this->save(); TODO: NON SONO D'ACCORDO A FARE IL SAVE IN QUESTI METODI
    }

    /**
     * Rifiuta l'annuncio (non approvato dal proprietario dell'appartamento). Stato finale.
     * 
     * @return void
     */
    public function rifiuta(): void
    {
        $this->stato = StatoAnnuncio::Rifiutato;
        //$this->save(); TODO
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
        //$this->save(); TODO
    }

    /**
     * Prolunga la scadenza: la durata riparte da oggi (rinnovo). Non cambia lo stato.
     * 
     * @return void
     */
    public function prolunga(): void
    {
        $this->scade_il = today()->addDays(self::DURATA_GIORNI);
        //$this-save();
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
    public function scopeDiAutore(Builder $query, Utente $autore): void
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
        // Produce WHERE tipo IN ('offerta_alloggio', 'ricerca_coinquilino', 'subentro)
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

    /**
     * Vecchio nome di scopeAttivi(), mantenuto solo finché esistono i chiamanti da sostituire
     * (home, DisponibilitaAlloggio). Da eliminare a fine revisione.
     * TODO 
     * @deprecated usare attivi()
     * @param  Builder<Annuncio>  $query
     * @return void
     */
    public function scopeVisibili(Builder $query): void
    {
        $this->scopeAttivi($query);
    }
}