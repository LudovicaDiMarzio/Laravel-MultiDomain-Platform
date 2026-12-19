<?php

namespace App\Models\RentRoom\Enums;

/**
 * Stato di un annuncio.
 * "Scaduto" non è uno stato; si ricava confrontando la data di scadenza dell'annuncio con oggi.
 */
enum StatoAnnuncio: string
{
    // In attesa dell'approvazione del proprietario (coinquilino e subentro).
    case InApprovazione = 'in_approvazione';

    // Visibile ed attivo.
    case Attivo = 'attivo';

    // Chiuso dall'autore (alloggio al completo, ricerca non più necessaria) o dall'amministratore.
    case Chiuso = 'chiuso';

    // Rifiutato dal proprietario dell'appartamento (coinquilino e subentro): non è mai stato pubblicato.
    case Rifiutato = 'rifiutato';

    /**
     * Testo da mostrare all'utente per questo stato.
     */
    public function etichetta(): string
    {
        return match ($this) {
            self::InApprovazione => 'In approvazione',
            self::Attivo => 'Attivo',
            self::Chiuso => 'Chiuso',
            self::Rifiutato => 'Rifiutato',
        };
    }
}