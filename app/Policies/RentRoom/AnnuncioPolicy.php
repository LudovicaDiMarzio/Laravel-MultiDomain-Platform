<?php

namespace App\Policies\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Enums\StatoAnnuncio;
use App\Models\RentRoom\Utente;

/**
 * Chi può fare cosa sugli annunci.
 * Nota: Laravel associa da solo la Policy al Model Annuncio. I permessi sono applicati
 * dai controller con il middlware "can:" (vedi middleware() nei controller)
 * 
 * Le Policy rispondono a "questo utente può eseguire questa operazione su questo annuncio?". 
 * Non decidono quali annunci compaiono in un elenco (lo fa la query del controller, con gli scope)
 * e non applicano le regole di disponibilità o di coesistenza tra annunci.
 */
class AnnuncioPolicy
{
    /**
     * Qualunque utente loggato può vedere la pagina "I miei annunci". L'elenco è limitato dal controller,
     * con la query sugli annunci dell'utente: una Policy autorizza un'azione, non filtra i risultati.
     *
     * @param  Utente  $utente
     * @return bool
     */
    public function viewAny(Utente $utente): bool
    {
        return true;
    }

    /**
     * Il catalogo degli alloggi è per gli ospiti e per gli studenti. Il proprietario non lo usa: per lui c'è
     * la bacheca delle richieste degli studenti (il controller lo manda lì).
     * Nota: "?Utente" (con il '?') fa arrivare qui anche gli ospiti, con $utente = null;
     * senza, Laravel risponderebbe "no" a chi non è loggato senza nemmeno chiamare il metodo.
     * 
     * @param Utente|null $utente
     * @return bool
     */
    public function vedeCatalogo(?Utente $utente): bool
    {
        return $utente === null || $utente->isStudente();
    }

    /**
     * La bacheca delle richieste degli studenti (chi cerca casa) è per gli utenti registrati: studenti e proprietari.
     * Un ospite non ha un Utente, quindi Laravel lo esclude da solo (il parametro non ha il '?').
     * 
     * @param Utente $utente
     * @return bool
     */
    public function vedeRichieste(Utente $utente): bool
    {
        return $utente->isStudente() || $utente->isProprietario();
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
     * Solo gli studenti pubblicano cercasi alloggio, cercasi coinquilino e subentro.
     * 
     * @param Utente $utente
     * @return bool
     */
    public function creaAnnuncioStudente(Utente $utente): bool
    {
        return $utente->isStudente();
    }

    /**
     * Un annuncio in corso può essere chiuso dal suo autore o dal proprietario dell'appartamento a cui si riferisce (che 
     * può quindi chiudere anche gli annunci pubblicati dagli studenti). Un annuncio scaduto ma 
     * ancora attivo si può chiudere; uno già chiuso o rifiutato no.
     * 
     * @param Utente $utente
     * @param Annuncio $annuncio
     * @return bool
     */
    public function chiudi(Utente $utente, Annuncio $annuncio): bool
    {
        return $annuncio->isInCorso()
            && ($this->isAutore($utente, $annuncio) || $this->isProprietarioDellAppartamento($utente, $annuncio));
    }

    /**
     * Si può rinnovare solo un proprio annuncio:
     * - attivo, anche se è già scaduto ('scaduto' non è uno stato: l'annuncio resta 'attivo' con la data passata);
     * - in approvazione ma scaduto: il proprietario non ha risposto in tempo ed il rinnovo lo reinvia.
     * Uno chiuso o rifiutato non si rinnova; uno in approvazione non ancora scaduto aspetta il proprietario.
     * 
     * @param Utente $utente
     * @param Annuncio $annuncio
     * @return bool
     */
    public function rinnova(Utente $utente, Annuncio $annuncio): bool
    {
        return $this->isAutore($utente, $annuncio)
            && ($annuncio->stato === StatoAnnuncio::Attivo
                || ($annuncio->stato === StatoAnnuncio::InApprovazione && $annuncio->isScaduto()));
    }

    /**
     * Si modifica solo un proprio annuncio in corso. Quali campi si possono modificare lo decide
     * la Form Request, in base al ruolo.
     * 
     * @param Utente $utente
     * @param Annuncio $annuncio
     * @return bool
     */
    public function modifica(Utente $utente, Annuncio $annuncio): bool 
    {
        return $annuncio->isInCorso() && $this->isAutore($utente, $annuncio);
    }

    /**
     * Solo i proprietari vedono la pagina delle approvazioni; l'elenco è limitato dal controller 
     * ai loro appartamenti.
     * 
     * @param Utente $utente
     * @return bool
     */
    public function gestisciApprovazioni(Utente $utente): bool 
    {
        return $utente->isProprietario();
    }

    /**
     * Si approva un annuncio solo se è in approvazione, non è scaduto e riguarda un appartamento proprio.
     * 
     * @param Utente $utente
     * @param Annuncio $annuncio
     * @return bool
     */
    public function approva(Utente $utente, Annuncio $annuncio): bool
    {
        return $annuncio->stato === StatoAnnuncio::InApprovazione
            && ! $annuncio->isScaduto()
            && $this->isProprietarioDellAppartamento($utente, $annuncio);
    }

    /**
     * Per rifiutare valgono le stesse condizioni dell'approvazione.
     * 
     * @param Utente $utente
     * @param Annuncio $annuncio
     * @return bool
     */
    public function rifiuta(Utente $utente, Annuncio $annuncio): bool 
    {
        return $this->approva($utente, $annuncio);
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
     * Indica se l'utente è il proprietario dell'appartamento a cui si riferisce l'annuncio.
     * Il Model Appartamento sa a chi appartiene (appartieneA()); i cercasi alloggio non hanno appartamento.
     * 
     * @param Utente $utente
     * @param Annuncio $annuncio
     * @return bool
     */
    private function isProprietarioDellAppartamento(Utente $utente, Annuncio $annuncio): bool
    {
        return $annuncio->appartamento?->appartieneA($utente) ?? false;
    }
}