<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\RentRoom\Utente;

/**
 * Popola il database del modulo RentRoom con dati di prova.
 * Da lanciare con:
 * php artisan db:seed --class=RentRoomSeeder --database=rentroom
 */
class RentRoomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Crea utenti casuali (studenti e proprietari) e due account di prova
     * con credenziali note, utili per provare il login in locale.
     * Non usare questi account in produzione.
     */
    public function run(): void
    {
        $this->call(RentRoomPoliSeeder::class);
        
        Utente::factory()->count(10)->create(); // Crea 10 utenti di esempio
        Utente::factory()->proprietario()->count(3)->create(); // Crea 3 proprietari di esempio

        // Account di prova con credenziali note (solo per lo sviluppo locale)
        // (password: "password")
        Utente::factory()->create(['email' => 'studente@rentroom.test']);
        Utente::factory()->proprietario()->create(['email' => 'proprietario@rentroom.test']);

        // Annunci di prova (con appartamenti e stanze): richiede gli utenti e i poli già creati
        $this->call(RentRoomAnnunciSeeder::class);
    }
}
