<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Crea la tabella degli annunci. Una sola tabella per tutti i tipi di annuncio;
     * cosa cambia tra l'uno e l'altro le dicono "tipo" e le colonne facoltative.
     */
    public function up(): void
    {
        Schema::create('annunci', function (Blueprint $table) {
            $table->id();

            // Chi ha pubblicato l'annuncio. Se l'utente viene eliminato, spariscono i suoi annunci.
            $table->foreignId('autore_id')->constrained('utenti')->cascadeOnDelete();

            $table->string('tipo', 30); // vedi enum TipoAnnuncio
            $table->string('stato', 30)->default('attivo'); // vedi enum StatoAnnuncio

            // Alloggio a cui si riferisce l'annuncio: obbligatorio per offerte, coinquilini
            // e subentri, vuoto per "ricerca alloggio". La stanza serve solo se si offre una
            // stanza o un posto letto. Se l'appartamento o la stanza vengono eliminati, spariscono
            // anche gli annunci che li riguardano.
            $table->foreignId('appartamento_id')->nullable()->constrained('appartamenti')->cascadeOnDelete();
            $table->foreignId('stanza_id')->nullable()->constrained('stanze')->cascadeOnDelete();

            // Che cosa si offre o si cerca (enum TipologiaAlloggio). Nelle ricerche è facoltativa
            // ("nessuna preferenza").
            $table->string('tipologia', 30)->nullable();

            $table->string('titolo', 150);
            $table->text('descrizione')->nullable();

            // In euro interi. Nelle offerte è il prezzo (riferito all'unità affittata), nelle 
            // ricerche è il budget massimo.
            $table->unsignedInteger('prezzo_mensile')->nullable();
            $table->boolean('spese_incluse')->nullable();
            $table->unsignedInteger('deposito_cauzionale')->nullable();

            $table->date('disponibile_dal')->nullable();
            $table->unsignedTinyInteger('coinquilini_presenti')->nullable();

            // Solo per "ricerca_alloggio": vicino a quale polo universitario si vuole abitare.
            // Per gli altri tipi la vicinanza si calcola dalle coordinate dell'appartamento.
            $table->foreignId('polo_preferito_id')->nullable()->constrained('poli_universitari');

            // Data di scadenza dell'annuncio, impostata dal sistema di pubblicazione e rinnovabile dall'autore.
            // Gli annunci scaduti non compaiono nelle bacheche.
            $table->date('scade_il');

            $table->timestamps();

            // Le query della home e delle bacheche filtrano quasi sempre per questi tre campi.
            $table->index(['tipo', 'stato', 'scade_il']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('annunci');
    }
};
