<?php

namespace Database\Factories\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\StatoAnnuncio;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use App\Models\RentRoom\PoloUniversitario;
use App\Models\RentRoom\Stanza;
use App\Models\RentRoom\Utente;
use Closure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory per il Model Annuncio del modulo RentRoom.
 * Per impostazione predefinita genera l'offerta di una stanza fatta da un proprietario.
 * Gli altri tipi si ottengono con gli stati: appartamentoIntero(), postoLetto(),
 * ricercaAlloggio(), ricercaCoinquilino(), subentro(); scaduto() e chiuso() servono a provare
 * la visibilità. I dati sono coerenti: l'appartamento appartiene ad un proprietario e la stanza
 * appartiene a quell'appartamento.
 *
 * @extends Factory<Annuncio>
 */
class AnnuncioFactory extends Factory
{
    /**
     * Model a cui la factory si riferisce.
     *
     * @var class-string<Annuncio>
     */
    protected $model = Annuncio::class;

    /**
     * Stato predefinito: offerta di una stanza, attiva e non scaduta.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'autore_id' => Utente::factory()->proprietario(),
            'tipo' => TipoAnnuncio::OffertaAlloggio,
            'stato' => StatoAnnuncio::Attivo,

            // Le due funzioni ricevono in $attributes i valori già calcolati più in alto:
            // così l'appartamento è del proprietario e la stanza è di quell'appartamento.
            'appartamento_id' => fn (array $attributes) => Appartamento::factory()
                ->create(['proprietario_id' => $attributes['autore_id']])->id,
            'stanza_id' => fn (array $attributes) => Stanza::factory()
                ->create(['appartamento_id' => $attributes['appartamento_id']])->id,
            'tipologia' => TipologiaAlloggio::Stanza,

            'titolo' => fake()->randomElement([
                "Stanza luminosa vicina all'università",
                'Camera in appartamento condiviso',
                'Stanza singola in zona tranquilla',
            ]),
            'descrizione' => fake()->randomElement([
                'Cerco una sistemazione tranquilla, non fumo e studio molto in casa.',
                'Studente fuori sede, ordinato e disponibile a dividere le spese.',
                'Cerco una stanza vicino al polo, anche per un periodo breve.',
                'Appartamento luminoso, ben collegato ai mezzi e vicino ai servizi.',
            ]),
            'prezzo_mensile' => fake()->numberBetween(200, 400),
            'spese_incluse' => fake()->boolean(),
            'deposito_cauzionale' => fake()->randomElement([null, 200, 300, 400]),
            'disponibile_dal' => fake()->dateTimeBetween('-2 weeks', '+5 months'),
            'coinquilini_presenti' => null,
            'polo_preferito_id' => null,
            'scade_il' => fake()->dateTimeBetween('+7 days', '+60 days'),
        ];
    }

    /**
     * Offerta dell'appartamento intero (senza una stanza specifica sull'annuncio,
     *  ma genera comunque 2-3 stanze nell'appartamento per coerenza col dominio).
     */
    public function appartamentoIntero(): static
    {
        return $this->state(fn () => [
            'stanza_id' => null,
            'tipologia' => TipologiaAlloggio::AppartamentoIntero,
            'titolo' => fake()->randomElement([
                'Appartamento intero per studenti',
                'Trilocale arredato vicino al centro',
            ]),
            'prezzo_mensile' => fake()->numberBetween(450, 900),
        ])->afterCreating(function (Annuncio $annuncio) {
            if ($annuncio->appartamento && $annuncio->appartamento->stanze()->doesntExist()) {
                Stanza::factory()
                    ->count(fake()->numberBetween(2, 3))
                    ->create(['appartamento_id' => $annuncio->appartamento_id]);
            }
        });
    }

    /**
     * Offerta di un posto letto in una stanza doppia o tripla.
     */
    public function postoLetto(): static
    {
        return $this->state(fn () => [
            'stanza_id' => $this->stanzaConPostiLetto(2, 3),
            'tipologia' => TipologiaAlloggio::PostoLetto,
            'titolo' => fake()->randomElement([
                'Posto letto in doppia',
                'Posto letto in camera condivisa',
            ]),
            'prezzo_mensile' => fake()->numberBetween(120, 250),
        ]);
    }

    /**
     * Ricerca di un alloggio fatta da uno studente: niente appartamento, il prezzo è il
     * budget massimo e c'è il polo vicino al quale si vorrebbe abitare.
     */
    public function ricercaAlloggio(): static
    {
        return $this->state(fn () => [
            'autore_id' => Utente::factory(), // uno studente
            'tipo' => TipoAnnuncio::RicercaAlloggio,
            'appartamento_id' => null,
            'stanza_id' => null,
            'tipologia' => fake()->optional()->randomElement(TipologiaAlloggio::cases()),
            'titolo' => fake()->randomElement([
                'Studente cerca stanza vicino a Coppito',
                'Cerco alloggio per il prossimo anno accademico',
            ]),
            'prezzo_mensile' => fake()->numberBetween(150, 500),
            'spese_incluse' => null,
            'deposito_cauzionale' => null,
            'polo_preferito_id' => fn () => PoloUniversitario::inRandomOrder()->value('id'),
        ]);
    }

    /**
     * Uno studente che vive già in un alloggio cerca un coinquilino: offre una stanza libera
     * oppure un posto letto in una stanza condivisa.
     */
    public function ricercaCoinquilino(): static
    {
        return $this->state(fn () => array_merge($this->attributiStudente(), [
            'tipo' => TipoAnnuncio::RicercaCoinquilino,
            'titolo' =>fake()->randomElement([
                'Cerco coinquilino per il mio appartamento',
                'Si libera un posto nel mio appartamento',
            ]),
            'coinquilini_presenti' => fake()->numberBetween(1, 3),
        ]));
    }

    /**
     * Uno studente lascia la propria stanza o il proprio posto letto e cerca chi subentra: 
     * disponibile da una data futura.
     */
    public function subentro(): static
    {
        return $this->state(fn () => array_merge($this->attributiStudente(), [
            'tipo' => TipoAnnuncio::Subentro,
            'titolo' => fake()->randomElement([
                'Subentro da marzo in appartamento condiviso',
                'Cerco chi subentra nel mio contratto',
            ]),
            'disponibile_dal' => fake()->dateTimeBetween('+1 month', '+6 months'),
        ]));
    }

    /**
     * Parte in comune tra coinquilino e subentro: l'autore è uno studente, mentre 
     * l'appartamento appartiene ad un proprietario esistente (o appena creato).
     * 
     * @return array<string, mixed>
     */
    // TODO: DA RIVEDEREEE
    private function attributiStudente(): array
    {
        $postoLetto = fake()->boolean();

        return [
            'autore_id' => Utente::factory(), // uno studente
            // Riusa un appartamento esistente (intestato ad un proprietario) oppure ne crea uno nuovo
            // tramite AppartamentoFactory (che imposta proprietario_id su un utente proprietario).
            'appartamento_id' => fn() => Appartamento::inRandomOrder()->value('id')
                ?? Appartamento::factory()->create()->id,
            'tipologia' => $postoLetto ? TipologiaAlloggio::PostoLetto : TipologiaAlloggio::Stanza,
            'stanza_id' => function (array $attributes) use ($postoLetto) {
                // Un posto letto richiede una camera condivisa (almeno 2 letti).
                $minLetti = $postoLetto ? 2 : 1;

                return Stanza::where('appartamento_id', $attributes['appartamento_id'])
                    ->where('posti_letto', '>=', $minLetti)
                    ->inRandomOrder()
                    ->value('id')
                    ?? Stanza::factory()->create([
                        'appartamento_id' => $attributes['appartamento_id'],
                        'posti_letto' => fake()->numberBetween($minLetti, $postoLetto ? 3 : 2),
                    ])->id;
            },
            'prezzo_mensile' => $postoLetto ? fake()->numberBetween(120, 250) : fake()->numberBetween(200, 400),
        ];
    }

    /**
     * Annuncio con la scadenza già passata (non deve comparire nelle bacheche).
     */
    public function scaduto(): static
    {
        return $this->state(fn () => [
            'scade_il' => fake()->dateTimeBetween('-30 days', '-1 day'),
        ]);
    }

    /**
     * Annuncio chiuso dall'autore (non deve comparire nelle bacheche).
     */
    public function chiuso(): static
    {
        return $this->state(fn () => [
            'stato' => StatoAnnuncio::Chiuso,
        ]);
    }

    /**
     * Funzione che crea una stanza dell'appartamento dell'annuncio con un numero di letti
     * compreso tra $min e $max, e ne restituisce l'id. Viene eseguita dalla factory quando
     * l'appartamento esiste già: per questo è una funzione e non un valore.
     */
    private function stanzaConPostiLetto(int $min, int $max): Closure
    {
        return fn (array $attributes) => Stanza::factory()->create([
            'appartamento_id' => $attributes['appartamento_id'],
            'posti_letto' => fake()->numberBetween($min, $max),
        ])->id;
    }
}