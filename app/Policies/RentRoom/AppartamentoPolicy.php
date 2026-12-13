<?php

namespace App\Policies\RentRoom;

use App\Models\RentRoom\Utente;
use App\Models\RentRoom\Appartamento;

/**
 * Chi può fare cosa sugli appartamenti.
 * Nota: Laravel associa da solo la Policy al Model Appartamento.
 * Ognuno gestisce solo gli appartamenti che ha inserito. L'elenco "i miei
 * appartamenti" è già limitato dal controller, quindi non serve un permesso per la visualizzazione.
 */
class AppartamentoPolicy
{
    /**
     * Chiunque abbia un account verificato può inserire un appartamento: i proprietari
     * per offrirlo, gli studenti per descrivere la casa in cui vivono (coinquilino, subentro).
     */
    public function create(Utente $utente): bool
    {
        return true;
    }

    /**
     * Si può modificare solo un appartamento che si è inserito.
     */
    public function update(Utente $utente, Appartamento $appartamento): bool
    {
        // (int): la colonna non ha un cast e potrebbe arrivare come testo.
        return (int) $appartamento->inserito_da_id === $utente->id;
    }

    /**
     * Si può eliminare solo un appartamento che si è inserito.
     */
    public function delete(Utente $utente, Appartamento $appartamento): bool
    {
        return $this->update($utente, $appartamento);
    }
}
