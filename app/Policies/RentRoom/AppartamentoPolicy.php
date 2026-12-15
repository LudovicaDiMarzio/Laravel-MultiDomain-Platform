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
     * Solo gli utenti con ruolo 'proprietario' possono inserire nuovi appartamenti.
     * 
     * @param Utente $utente
     * @return bool
     */
    public function create(Utente $utente): bool
    {
        return $utente->isProprietario();
    }

    /**
     * Si può modificare solo un appartamento che si è inserito.
     * 
     * @param Utente $utente
     * @param Appartamento $appartamento
     * @return bool
     */
    public function update(Utente $utente, Appartamento $appartamento): bool
    {
        // (int): la colonna non ha un cast e potrebbe arrivare come testo.
        return $utente->isProprietario()
            && (int) $appartamento->proprietario_id === $utente->id;
    }

    /**
     * Si può eliminare solo un appartamento che si è inserito.
     * 
     * @param Utente $utente
     * @param Appartamento $appartamento
     * @return bool
     */
    public function delete(Utente $utente, Appartamento $appartamento): bool
    {
        return $this->update($utente, $appartamento);
    }

    /**
     * Solo gli utenti con ruolo 'proprietario' possono accedere alla sezione di gestione degli immobili.
     * 
     * @param Utente $utente
     * @return bool
     */
    public function viewAny(Utente $utente): bool
    {
        return $utente->isProprietario();
    }
}
