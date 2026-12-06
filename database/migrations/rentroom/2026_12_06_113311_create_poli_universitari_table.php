<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Crea la tabella dei poli universitari.
     * È un elenco di dati (non un enum) compilato dal seeder: aggiungere un polo è una riga in più.
     */
    public function up(): void
    {
        Schema::create('poli_universitari', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 100)->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('poli_universitari');
    }
};
