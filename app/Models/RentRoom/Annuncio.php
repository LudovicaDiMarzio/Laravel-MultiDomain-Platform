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

    protected $connection = 'rentroom';
    protected $table = 'annunci';

    /**
     * Valori predefiniti di un annuncio nuovo, coerenti con quelli della tabella.
     * 
     * @var array<string, mixed>
     */
    protected $attributes = [
        'stato' => 'attivo,'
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
    // TODO: da controllare...se uno studente pubblica un annuncio su un alloggio di cui c'è l'annuncio originale pubblicato dal proprietario deve esserci il collegamento (FORSE è UN ALTRO METODO??)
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