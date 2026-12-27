<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indici per i due accessi più frequenti ai controlli sugli annunci: gli annunci attivi di un 
     * appartamento (regole D) e gli annunci aperti di un autore (regola A). Entrambi filtrano per
     * stato e scadenza, quindi l'indice li include nello stesso ordine delle condizioni.
     * 
     * @return void
     */
    public function up(): void
    {
        Schema::connection('rentroom')->table('annunci', function (Blueprint $table) {
            $table->index(['appartamento_id', 'stato', 'scade_il'], 'annunci_appartamento_stato_scadenza_index');
            $table->index(['autore_id', 'stato', 'scade_il'], 'annunci_autore_stato_scadenza_index');
        });
    }

    /**
     * Rimuove i due indici.
     * 
     * @return void
     */
    public function down(): void
    {
        Schema::connection('rentroom')->table('annunci', function (Blueprint $table) {
            $table->dropIndex('annunci_appartamento_stato_scadenza_index');
            $table->dropIndex('annunci_autore_stato_scadenza_index');
        });
    }
};
