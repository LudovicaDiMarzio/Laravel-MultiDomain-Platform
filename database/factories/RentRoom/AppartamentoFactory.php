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
     * Stato predefinito di un appartamento.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Per usare un proprietario esistente: ->create(['proprietario_id' => $utente->id]).
            'proprietario_id' => Utente::factory()->proprietario(),
            'citta' => "L'Aquila",
            'zona' => fake()->randomElement([
                'Centro storico', 'Pettino', 'Torrione', 'Torretta', 'Bellavista', 'Coppito', 'Roio',
            ]),
            'indirizzo' => fake('it_IT')->streetAddress(),
            'descrizione' => fake()->randomElement([
                'Appartamento luminoso, a pochi minuti dai mezzi pubblici.',
                'Zona tranquilla, con supermercati e servizi vicini.',
                'Appartamento ristrutturato di recente, ben collegato ai poli universitari.',
            ]),
            'numero_bagni' => fake()->numberBetween(1, 3),
            'superficie' => fake()->numberBetween(45, 140),

            // Punto casuale nell'area della città: sono coordinate di prova e non
            // corrispondono all'indirizzo.
            'latitudine' => fake()->randomFloat(7, 42.33, 42.38),
            'longitudine' => fake()->randomFloat(7, 13.33, 13.43),
        ];
    }
}