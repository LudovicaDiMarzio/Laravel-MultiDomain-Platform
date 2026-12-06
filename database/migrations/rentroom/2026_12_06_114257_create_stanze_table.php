<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Crea la tabella delle stanze di un appartamento.
     */
    public function up(): void
    {
        Schema::create('stanze', function (Blueprint $table) {
            $table->id();

            // Se l'appartamento viene eliminato, spariscono anche le sue stanze.
            $table->foreignId('appartamento_id')->constrained('appartamenti')->cascadeOnDelete();

            $table->string('nome', 100); // es. "Camera 1"

            // Quanti letti ci sono nella stanza: 1 singola, 2 doppia, 3 tripla...
            $table->unsignedTinyInteger('posti_letto')->default(1);

            $table->unsignedSmallInteger('superficie')->nullable(); // metri quadri

            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stanze');
    }
};
