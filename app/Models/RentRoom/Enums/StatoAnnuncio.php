<?php

namespace App\Models\RentRoom\Enums;

/**
 * Stato di un annuncio. Il valore (stringa) è quello salvato nella colonna "stato". 
 * "Scaduto" non è uno stato; si ricava confrontando la data di scadenza dell'annuncio con oggi (vedi Annuncio::isScaduto()).
 * L'enum descrive solo gli stati: le regole di pubblicazione ed i permessi stanno altrove.
 */
enum StatoAnnuncio: string
{
    // Inviato da uno studente; in attesa dell'approvazione del proprietario (coinquilino e subentro).
    case InApprovazione = 'in_approvazione';

    // Pubblicato.
    case Attivo = 'attivo';

    // Chiuso dall'autore (alloggio al completo, ricerca non più necessaria), dal proprietario dell'appartamento o dall'amministratore. Stato finale.
    case Chiuso = 'chiuso';

    // Rifiutato dal proprietario dell'appartamento (coinquilino e subentro): non viene pubblicato. Stato finale.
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

    /**
     * Gli stati "in corso": l'annuncio non è concluso (attivo o in approvazione), anche se scaduto.
     * È l'unica definizione: la usano sia gli scope sia i predicati di Annuncio.
     * 
     * @return list<self>
     */
    public static function inCorso(): array {
        return [self::Attivo, self::InApprovazione];
    }
}