<?php

namespace App\Models\RentRoom;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Appartamento inserito sulla piattaforma.
 * Esiste a prescindere dagli annunci: può averne zero, uno o più, pubblicati in momenti diversi.
 * Chi lo inserisce può gestirlo, ma non è per forza il proprietario legale.
 */
class Appartamento extends Model
{
    use HasFactory;

    protected $connection = 'rentroom';
    protected $table = 'appartamenti';

    /**
     * Campi compilabili in blocco; inserito_da_id non è incluso: lo imposta il codice, 
     * creando l'appartamento dalla relazione dell'utente ($utente->appartamenti()->create(...)).
     * 
     * @var list<string>
     */
    protected $fillable = [
        'citta',
        'zona',
        'indirizzo',
        'descrizione',
        'numero_bagni',
        'superficie',
        'latitudine',
        'longitudine',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numeri_bagni' => 'integer',
            'superficie' => 'integer',
            'latitudine' => 'float',
            'longitudine' => 'float',
        ];
    }

    /**
     * L'utente che ha inserito l'appartamento sulla piattaforma.
     */
    public function inseritoDA(): BelongsTo
    {
        return $this->belongsTo(Utente::class, 'inserito_da_id');
    }

    /**
     * Le stanze dell'appartamento.
     */
    public function stanze(): HasMany
    {
        return $this->hasMany(Stanza::class);
    }

    /**
     * Gli annunci che riguardano questo appartamento (offerte, coinquilini, subentri).
     */
    public function annunci(): HasMany
    {
        return $this->hasMany(Annuncio::class);
    }
}