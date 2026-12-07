<?php

namespace Database\Factories\RentRoom;

use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Stanza;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory per il Model Stanza del modulo RentRoom.
 *
 * @extends Factory<Stanza>
 */
class StanzaFactory extends Factory
{
    /**
     * Model a cui la factory si riferisce.
     *
     * @var class-string<Stanza>
     */
    protected $model = Stanza::class;

    /**
     * Stato predefinito di una stanza: più spesso singola, a volte doppia o tripla.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Per usare un appartamento esistente: ->create(['appartamento_id' => $appartamento->id]).
            'appartamento_id' => Appartamento::factory(),
            'nome' => 'Camera '.fake()->numberBetween(1, 4),
            'posti_letto' => fake()->randomElement([1, 1, 1, 2, 3]),
            'superficie' => fake()->numberBetween(9, 22),
        ];
    }
}