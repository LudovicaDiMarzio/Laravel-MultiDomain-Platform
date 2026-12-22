<?php

namespace App\Policies\RentRoom;

use App\Models\RentRoom\Utente;
use App\Models\RentRoom\Appartamento;

/**
 * Chi può fare cosa sugli appartamenti.
 * Nota: Laravel associa da solo la Policy al Model Appartamento.
 * 
 * Solo i proprietari gestiscono appartamenti e ciascuno solo i propri. Come per gli annunci,
 * la Policy autorizza un'azione su un appartamento: quali appartamenti compaiono nell'elenco "I miei
 * appartamenti" lo decide la query del controller (la relazione $utente->appartamenti()).
 */
class AppartamentoPolicy
{
    /**
     * Solo i proprietari accedono alla sezione di gestione degli immobili.
     * 
     * @param Utente $utente
     * @return bool
     */
    public function viewAny(Utente $utente): bool
    {
        return $utente->isProprietario();
    }

    /**
     * Solo i proprietari inseriscono nuovi appartamenti.
     * 
     * @param Utente $utente
     * @return bool
     */
    public function create(Utente $utente): bool
    {
        return $utente->isProprietario();
    }

    /**
     * Si modifica solo un appartamento di cui si è proprietari.
     * 
     * @param Utente $utente
     * @param Appartamento $appartamento
     * @return bool
     */
    public function update(Utente $utente, Appartamento $appartamento): bool
    {
        return $appartamento->appartieneA($utente);
    }

    /**
     * Si elimina solo un appartamento di cui si è proprietari. L'eliminazione è comunque impedita
     * dalla regola I1 se l'appartamento ha annunci aperti, ma quella è una regola di business, non un permesso.
     * 
     * @param Utente $utente
     * @param Appartamento $appartamento
     * @return bool
     */
    public function delete(Utente $utente, Appartamento $appartamento): bool
    {
        return $appartamento->appartieneA($utente);
    }

    
}
