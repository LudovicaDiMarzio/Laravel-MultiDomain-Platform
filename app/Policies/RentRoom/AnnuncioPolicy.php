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
     * Un annuncio aperto può essere chiuso dal suo autore o dal proprietario dell'appartamento a cui si riferisce (che 
     * può quindi chiudere anche gli annunci pubblicati dagli studenti).
     * Un annuncio 'Rifiutato' non può essere chiuso.
     * 
     * @param Utente $utente
     * @param Annuncio $annuncio
     * @return bool
     */
    public function chiudi(Utente $utente, Annuncio $annuncio): bool
    {
        $aperto = in_array($annuncio->stato, [StatoAnnuncio::Attivo, StatoAnnuncio::InApprovazione], true);

        return $aperto
            && ($this->isAutore($utente, $annuncio) || $this->isProprietarioDellAppartamento($utente, $annuncio));
    }

    /**
     * Indica se l'utente è il proprietario dell'appartamento a cui si riferisce l'annuncio.
     */
    private function isProprietarioDellAppartamento(Utente $utente, Annuncio $annuncio): bool
    {
        return $utente->isProprietario()
            && (int) $annuncio->appartamento?->proprietario_id === $utente->id;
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

    /**
     * Solo gli studenti pubblicano cercasi, ricerca coinquilino e subentro.
     */
    public function creaAnnuncioStudente(Utente $utente): bool
    {
        return $utente->isStudente();
    }

    /**
     * Solo i proprietari vedono la pagina delle approvazioni; l'elenco è limitato dal controller ai loro appartamenti.
     */
    public function gestisciApprovazioni(Utente $utente): bool 
    {
        return $utente->isProprietario();
    }

    /**
     * Si approva un annuncio solo se è in approvazione, non è scaduto e riguarda un appartamento proprio.
     */
    public function approva(Utente $utente, Annuncio $annuncio): bool
    {
        return $utente->isProprietario()
            && $annuncio->stato === StatoAnnuncio::InApprovazione
            && ! $annuncio->isScaduto()
            && $this->isProprietarioDellAppartamento($utente, $annuncio);
    }

    /**
     * Per rifiutare valgono le stesse condizioni dell'approvazione.
     */
    public function rifiuta(Utente $utente, Annuncio $annuncio): bool 
    {
        return $this->approva($utente, $annuncio);
    }
}