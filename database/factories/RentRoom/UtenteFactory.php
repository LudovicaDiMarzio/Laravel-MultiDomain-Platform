<?php

namespace Database\Factories\RentRoom;

use App\Models\RentRoom\Enums\RuoloUtente;
use App\Models\RentRoom\Utente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory per il Model Utente del modulo RentRoom.
 * 
 * Per impostazione predefinita, genera uno studente;
 * si usa lo stato proprietario() per generare un proprietario.
 */

/**
 * @extends Factory<Utente>
 */
class UtenteFactory extends Factory
{
    /**
     * Model a cui la factory si riferisce.
     * 
     * @var class-string<Utente>
     */
    protected $model = Utente::class;


    /**
     * Define the model's default state.
     * Stato predefinito: uno studente.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ruolo' => RuoloUtente::Studente,
            'nome' => fake()->firstName(),
            'cognome' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => 'password', // Il cast 'hashed' del Model la cifra automaticamente
            'telefono' => fake()->numerify('3#########'),
            'data_nascita' => fake()->dateTimeBetween('-30 years', '-19 years'),
        ];
    }

    /**
     * Stato "proprietario": cambia il ruolo ed usa una fascia di età più alta.
     */
    public function proprietario(): static
    {
        return $this->state(fn() => [
            'ruolo' => RuoloUtente::Proprietario,
            'data_nascita' => fake()->dateTimeBetween('-70 years', '-30 years'), // Età più avanzata per i proprietari
        ]);
    }
}
