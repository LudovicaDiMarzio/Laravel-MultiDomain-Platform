<?php

namespace App\Models\RentRoom;

use Illuminate\Database\Eloquent\Model;

/**
 * Polo universitario (es. Coppito, Roio): un elenco di dati inserito dal seeder.
 * Ha una posizione sulla mappa, usata per calcolare la distanza dagli appartamenti.
 */
class PoloUniversitario extends Model
{
    protected $connection = 'rentroom';
    protected $table = 'poli_universitari';

    /**
     *  @var list<string> 
     */
    protected $fillable = [
        'nome',
        'latitudine',
        'longitudine',
    ];

    /**
     * Le coordinate vengono lette come numeri e non come testo.
     * 
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitudine' => 'float',
            'longitudine' => 'float',
        ];
    }

}