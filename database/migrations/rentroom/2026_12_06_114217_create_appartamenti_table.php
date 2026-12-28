<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Crea la tabella degli appartamenti.
     */
    public function up(): void
    {
        Schema::create('appartamenti', function (Blueprint $table) {
            $table->id();

            // Proprietario dell'immobile (utente con ruolo 'proprietario')
            // Se il proprietario viene eliminato, spariscono anche i suoi appartamenti.
            $table->foreignId('proprietario_id')->constrained('utenti')->cascadeOnDelete();

            // Codice univoco leggibile (es. RR-4821) generato automaticamente alla creazione:
            // il proprietario li comunica ai propri inquilini per permettere loro di collegare
            // annunci di subentro o ricerca coinquilino senza esporre indirizzi privati.
            $table->string('codice', 10)->unique();

            $table->string('citta', 100);
            $table->string('zona', 100)->nullable(); // zona/quartiere (facoltativo)
            $table->string('indirizzo');

            $table->text('descrizione')->nullable();
            $table->unsignedTinyInteger('numero_bagni')->default(1);
            $table->unsignedSmallInteger('superficie')->nullable(); // metri quadri

            // Posizione sulla mappa (obbligatoria): il proprietario mette un segnaposto nel form.
            // Serve alla mappa ed alla distanza dai poli universitari (filtro "vicino ad un polo").
            // 7 decimali sono circa 1cm di precisione.
            $table->decimal('latitudine', 10, 7);
            $table->decimal('longitudine', 10, 7);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appartamenti');
    }
};
