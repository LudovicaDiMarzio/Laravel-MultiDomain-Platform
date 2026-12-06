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

            // Chi ha inserito l'appartamento sulla piattaforma e può gestirlo. Non è necessariamente il
            // proprietario legale: un inquilino che cerca coinquilini o propone un subentro
            // inserisce l'appartamento in cui vive (il proprietario potrebbe non essere sulla piattaforma). 
            // Se l'utente viene eliminato, spariscono anche i suoi appartamenti.
            $table->foreignId('inserito_da_id')->constrained('utenti')->cascadeOnDelete();

            // Polo universitario vicino, indicato da chi inserisce l'appartamento. È facoltativo:
            // un appartamento lontano da tutti i poli potrebbe non indicarne nessuno. Serve al filtro
            // "polo universitario" della ricerca. Un polo in uso non si può eliminare.
            $table->foreignId('polo_id')->nullable()->constrained('poli_universitari');

            $table->string('citta', 100);
            $table->string('zona', 100)->nullable();
            $table->string('indirizzo');
            $table->text('descrizione')->nullable();
            $table->unsignedTinyInteger('numero_bagni')->default(1);

            // Posizione sulla mappa (facoltativa): servirà alla ricerca per mappa.
            // 7 decimali sono circa 1cm di precisione.
            $table->decimal('latitudine', 10, 7)->nullable();
            $table->decimal('longitudine', 10, 7)->nullable();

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
