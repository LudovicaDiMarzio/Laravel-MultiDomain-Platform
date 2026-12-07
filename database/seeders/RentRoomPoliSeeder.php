<?php

namespace Database\Seeders;

use App\Models\RentRoom\PoloUniversitario;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Inserisce i poli universitari dell'Università dell'Aquila nel database di RentRoom.
 * Si può rieseguire senza creare duplicati: un polo con lo stesso nome viene aggiornato.
 */
class RentRoomPoliSeeder extends Seeder
{
    /**
     * Poli: nome e posizione in gradi decimali (latitudine e longitudine), copiati da una mappa.
     *
     * @var list<array{nome: string, latitudine: float|null, longitudine: float|null}>
     */
    private const POLI = [
        // Via Vetoio, Coppito
        ['nome' => 'Polo di Coppito', 'latitudine' => 42.368531, 'longitudine' => 13.351059],

        // Piazzale Ernesto Pontieri 1, Monteluco di Roio
        ['nome' => 'Polo di Roio', 'latitudine' => 42.3367676, 'longitudine' => 13.3577942],

        // Viale Nizza 14 (area umanistica)
        ['nome' => 'Polo Centro', 'latitudine' => 42.3604223, 'longitudine' => 13.3665505],
    ];

    /**
     * Esegue il seeder.
     *
     * @throws RuntimeException se di un polo mancano le coordinate
     */
    public function run(): void
    {
        // Prima si controlla tutto, così un errore non lascia i poli inseriti a metà.
        foreach (self::POLI as $polo) {
            if ($polo['latitudine'] === null || $polo['longitudine'] === null) {
                throw new RuntimeException(
                    "Mancano le coordinate del polo \"{$polo['nome']}\": compilale in RentRoomPoliSeeder."
                );
            }
        }

        foreach (self::POLI as $polo) {
            // updateOrCreate: cerca per nome; se esiste aggiorna le coordinate, altrimenti crea.
            PoloUniversitario::updateOrCreate(
                ['nome' => $polo['nome']],
                ['latitudine' => $polo['latitudine'], 'longitudine' => $polo['longitudine']],
            );
        }
    }
}