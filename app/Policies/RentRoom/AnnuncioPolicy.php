<?php

namespace App\Policies\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Enums\StatoAnnuncio;
use App\Models\RentRoom\Utente;

/**
 * Chi può fare cosa sugli annunci.
 * Nota: Laravel associa da solo la Policy al Model Annuncio. I permessi sono applicati
 * dai controller con il middlware "can:" (vedi middleware() nei controller)
 */
class AnnuncioPolicy
{
    /**
     * Qualunque utente loggato può vedere la pagina "I miei annunci"; l'elenco è comunque
     * limitato dal controller agli annunci dell'utente.
     *
     * @param  Utente  $utente
     * @return bool
     */
    public function viewAny(Utente $utente): bool
    {
        return true;
    }

    /**
     * Solo i proprietari possono pubblicare l'offerta di un alloggio (tipologia 'offerta_alloggio').
     * 
     * @param Utente $utente
     * @return bool
     */
    public function creaOfferta(Utente $utente): bool
    {
        return $utente->isProprietario();
    }

    /**
     * Si può chiudere solo un proprio annuncio non ancora chiuso.
     * 
     * @param Utente $utente
     * @param Annuncio $annuncio
     * @return bool
     */
    public function chiudi(Utente $utente, Annuncio $annuncio): bool
    {
        return $this->isAutore($utente, $annuncio)
            && $annuncio->stato !== StatoAnnuncio::Chiuso;
    }

    /**
     * Si può rinnovare solo un proprio annuncio attivo, anche se è già scaduto
     * ('scaduto' non è uno stato: l'annuncio resta 'attivo' con la data di scadenza passata).
     * Uno chiuso non si rinnova; uno in approvazione non è ancora pubblicato.
     * 
     * @param Utente $utente
     * @param Annuncio $annuncio
     * @return bool
     */
    public function rinnova(Utente $utente, Annuncio $annuncio): bool
    {
        return $this->isAutore($utente, $annuncio)
            && $annuncio->stato === StatoAnnuncio::Attivo;
    }

    /**
     * Indica se l'utente è l'autore dell'annuncio.
     * 
     * @param Utente $utente
     * @param Annuncio $annuncio
     * @return bool
     */
    private function isAutore(Utente $utente, Annuncio $annuncio): bool
    {
        // (int): la colonna non ha un cast e potrebbe arrivare come testo
        return (int) $annuncio->autore_id === $utente->id;
    }
}