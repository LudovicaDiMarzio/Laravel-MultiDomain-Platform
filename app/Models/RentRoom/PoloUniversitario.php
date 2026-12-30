<?php

namespace App\Models\RentRoom;

use Illuminate\Database\Eloquent\Model;

/**
 * Polo universitario (es. Coppito, Roio): un elenco di dati inserito dal seeder.
 * Ha una posizione sulla mappa, usata per calcolare la distanza dagli appartamenti.
 */
class PoloUniversitario extends Model
{
    /**
     * Distanza massima, in km in linea d'aria, entro cui un appartamento si considera "vicino" ad un polo.
     * È uguale per tutti i poli ed è fissa: l'utente non la sceglie. Il catalogo la usa per filtrare
     * quando si seleziona un polo e per decidere se mostrare "a X km dal polo" sulla card.
     * Non tutti gli appartamenti sono vicini ad un polo: fuori da questo raggio non si mostra nulla.
     */
    public const RAGGIO_VICINANZA_KM = 2;
    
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