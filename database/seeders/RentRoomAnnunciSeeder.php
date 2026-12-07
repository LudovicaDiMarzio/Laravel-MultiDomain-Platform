<?php

namespace Database\Seeders;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Enums\RuoloUtente;
use App\Models\RentRoom\Utente;
use Illuminate\Database\Seeder;

/**
 * Inserisce annunci di prova di tutti i tipi, con i relativi appartamenti e stanze.
 * Presuppone che esistano già gli utenti e i poli universitari: si lancia dopo
 * RentRoomSeeder (che lo richiama). 
 * Da solo: php artisan db:seed --class=RentRoomAnnunciSeeder --database=rentroom
 */
class RentRoomAnnunciSeeder extends Seeder
{
    /**
     * Esegue il seeder.
     */
    public function run(): void
    {
        $proprietari = Utente::where('ruolo', RuoloUtente::Proprietario->value)->get();
        $studenti = Utente::where('ruolo', RuoloUtente::Studente->value)->get();

        // recycle() fa scegliere agli annunci tra gli utenti esistenti, invece di creare
        // un utente nuovo per ogni annuncio.

        // Offerte dei proprietari
        Annuncio::factory()->count(6)->recycle($proprietari)->create();
        Annuncio::factory()->appartamentoIntero()->count(3)->recycle($proprietari)->create();
        Annuncio::factory()->postoLetto()->count(3)->recycle($proprietari)->create();

        // Annunci degli studenti
        Annuncio::factory()->ricercaAlloggio()->count(5)->recycle($studenti)->create();
        Annuncio::factory()->ricercaCoinquilino()->count(3)->recycle($studenti)->create();
        Annuncio::factory()->subentro()->count(3)->recycle($studenti)->create();

        // Due annunci che non devono risultare visibili: servono a provare i filtri.
        Annuncio::factory()->scaduto()->recycle($proprietari)->create();
        Annuncio::factory()->chiuso()->recycle($proprietari)->create();
    }
}