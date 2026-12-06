<?php

namespace App\Models\RentRoom;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Stanza di un appartamento.
 * Il posto letto non è un Model; è un letto della stanza e il loro numero è posti_letto
 */
class Stanza extends Model
{
    use HasFactory;

    protected $connection = 'rentroom';
    protected $table = 'stanze';

    /**
     * Campi compilabili in blocco; appartamento_id non è incluso: lo imposta il codice,
     * creando la stanza dalla relazione dell'appartamento ($appartamento->stanze()->create(...)).
     * 
     * @var list<string>
     */
    protected $fillable = [
        'nome',
        'posti_letto',
        'superficie',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'posti_letto' => 'integer',
            'superficie' => 'integer',
        ];
    }

    /**
     * L'appartamento di cui la stanza fa parte.
     */
    public function appartamento(): BelongsTo
    {
        return $this->belongsTo(Appartamento::class);
    }

    /**
     * Gli annunci che offrono questa stanza o un suo posto letto.
     */
    public function annunci(): HasMany
    {
        return $this->hasMany(Annuncio::class);
    }
}