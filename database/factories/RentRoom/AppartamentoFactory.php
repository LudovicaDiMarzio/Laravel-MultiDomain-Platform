<?php

namespace Database\Factories\RentRoom;

use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Utente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory per il Model Appartamento del modulo RentRoom.
 * Genera appartamenti a L'Aquila con una posizione casuale nella zona della città,
 * inseriti per impostazione predefinita da un proprietario nuovo.
 *
 * @extends Factory<Appartamento>
 */
class AppartamentoFactory extends Factory
{
    /**
     * Model a cui la factory si riferisce.
     *
     * @var class-string<Appartamento>
     */
    protected $model = Appartamento::class;

    /**
     * Zone dell'Aquila con un punto centrale [latitudine, longitudine]. 
     * Servono a dare agli appartamenti di prova una posizione coerente con la zona, così la distanza dai
     * poli ha senso: Coppito, Roio e Centro storico sono vicini ai rispettivi poli (sono posizioni indicative).
     * 
     * @var array<string, array{0: float, 1: float}>
     */
    private const ZONE = [
        'Centro storico' => [42.3499, 13.3995],
        'Coppito' => [42.3680, 13.3500],
        'Roio' => [42.3385, 13.3735],
        'Pettino' => [42.3749197, 13.3488607],
        'Torrione' => [42.358683, 13.4048053],
        'Torretta' => [42.3439226, 13.4075689],
        'Bellavista' => [42.3357915, 13.4004464],
    ];

    /**
     * Stato predefinito di un appartamento.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $zona = fake()->randomElement(array_keys(self::ZONE));
        [$latitudineZona, $longitudineZona] = self::ZONE[$zona];

        return [
            // Per usare un proprietario esistente: ->create(['proprietario_id' => $utente->id]).
            'proprietario_id' => Utente::factory()->proprietario(),
            'citta' => "L'Aquila",
            'zona' => $zona,
            'indirizzo' => fake('it_IT')->streetAddress(),
            'descrizione' => fake()->randomElement([
                'Appartamento luminoso, a pochi minuti dai mezzi pubblici.',
                'Zona tranquilla, con supermercati e servizi vicini.',
                'Appartamento ristrutturato di recente, ben collegato ai poli universitari.',
            ]),
            'numero_bagni' => fake()->numberBetween(1, 3),
            'superficie' => fake()->numberBetween(45, 140),

            // Punto vicino al centro della zona (a qualche centinaio di metri): sono coordinate di prova 
            // e non corrispondono all'indirizzo.
            'latitudine' => round($latitudineZona + fake()->randomFloat(5, -0.004, 0.004), 7),
            'longitudine' => round($longitudineZona + fake()->randomFloat(5, -0.005, 0.005), 7),
        ];
    }
}