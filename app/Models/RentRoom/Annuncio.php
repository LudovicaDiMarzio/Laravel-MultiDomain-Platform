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
 */
class Annuncio extends Model
{
    use HasFactory;

    /**
     * Durata in giorni di un annuncio, dalla pubblicazione o dall'ultimo rinnovo.
     */
    public const DURATA_GIORNI = 30;
    
    protected $connection = 'rentroom';
    protected $table = 'annunci';

    /**
     * Valori predefiniti di un annuncio nuovo, coerenti con quelli della tabella.
     * 
     * @var array<string, mixed>
     */
    protected $attributes = [
        'stato' => 'attivo',
    ];

    /**
     * Campi compilabili in blocco. Restano fuori quelli che imposta il sistema: autore_id
     * (l'utente loggato), stato e scade_il. Appartamento, stanza e polo arrivano dal form:
     * la Form Request controlla che esistano e che l'appartamento sia dell'utente.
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

    // Nota: un metodo di un Model che inizia con 'scope' diventa una
    // condizione riutilizzabile: Laravel toglie il prefisso e lo rende
    // chiamabile sulla query come (es.) ->conAlloggio(), passandogli solo 
    // la query in costruzione (Builder).

    /**
     * Limita la query agli annunci visibili: attivi e non scaduti.
     * L'ultimo giorno indicato in scade_il l'annuncio è ancora visibile.
     */
    public function scopeVisibili(Builder $query): void
    {
        $query->where('stato', StatoAnnuncio::Attivo->value)
            ->whereDate('scade_il', '>=', today());
    }

    /**
     * Limita la query agli annunci che offrono un alloggio (offerte, coinquilini, subentri).
     * Nei Controller userò Annuncio::conAlloggio()->get()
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
     * Limita la query agli annunci di chi cerca un alloggio.
     * Nei Controller userò Annuncio::ricerche()->get()
     */
    public function scopeRicerche(Builder $query): void
    {
        $query->where('tipo', TipoAnnuncio::RicercaAlloggio->value);
    }

    /**
     * Limita le query agli annunci "aperti", cioè che occupano ancora l'alloggio:
     * attivi o in approvazione e non scaduti. Serve a decidere se un appartamento o 
     * una stanza di possono eliminare o ridimensionare senza perdere annunci in corso.
     */
    public function scopeAperti(Builder $query): void
    {
        $query->whereIn('stato', [StatoAnnuncio::Attivo->value, StatoAnnuncio::InApprovazione->value])
            ->where(function (Builder $q) {
                $q->whereNull('scade_il')->orWhereDate('scade_il', '>=', today());
            });
    }

    
    /**
     * Testo della disponibilità per le card: "Disponibile ora" oppure "Libero a partire da marzo 2027".
     * Grazie al cast 'disponibile_dal' è un oggetto Carbon, oppure null
     */
    public function testoDisponibilita(): string
    {
        // Se è null, già passata o oggi, il testo è "Disponibile ora"; lte = less than or equal.
        if ($this->disponibile_dal === null || $this->disponibile_dal->lte(today())) {
            return 'Disponibile ora';
        }

        // locale('it') serve perché la lingua dell'applicazione è l'inglese (altrimenti avremmo es. "March").
        // copy() fa una copia della data prima di cambiarle la lingua per non modificare l'oggetto che
        // appartiene al Model.
        return 'Libero a partire da '.$this->disponibile_dal->copy()->locale('it')->translatedFormat('F Y');
    }

    /**
     * Indica se la data di scadenza è passata.
     */
    public function isScaduto(): bool
    {
        return $this->scade_il->isBefore(today());
    }

    /**
     * L'utente che ha pubblicato l'annuncio.
     */
    public function autore(): BelongsTo
    {
        return $this->belongsTo(Utente::class, 'autore_id');
    }

    /**
     * L'appartamento a cui si riferisce l'annuncio (vuoto per "ricerca_alloggio").
     */
    public function appartamento(): BelongsTo
    {
        return $this->belongsTo(Appartamento::class);
    }

    /**
     * La stanza offerta, se l'annuncio riguarda una stanza o un posto letto.
     */
    public function stanza(): BelongsTo
    {
        return $this->belongsTo(Stanza::class);
    }

    /**
     * Solo per "ricerca_alloggio": il polo vicino al quale si vorrebbe abitare.
     */
    public function poloPreferito(): BelongsTo
    {
        return $this->belongsTo(PoloUniversitario::class, 'polo_preferito_id');
    }
}