<?php

namespace App\Models\RentRoom\Enums;

/**
 * Tipo di annuncio pubblicato su RentRoom.
 * Il valore (stringa) è quello salvato nella colonna "tipo" della tabella annunci.
 */

enum TipoAnnuncio: string 
{
    // Un proprietario offre un alloggio (appartamento, stanza o posto letto)
    case OffertaAlloggio = 'offerta_alloggio';

    // Uno studente cerca un alloggio (cercasi sistemazione).
    case RicercaAlloggio = 'ricerca_alloggio';

    // Uno studente che vive già in un alloggio cerca un coinquilino.
    case RicercaCoinquilino = 'ricerca_coinquilino';

    // Uno studente lascia il proprio posto e cerca chi subentra.
    case Subentro = 'subentro';

    /**
     * Testo da mostrare all'utente per questo tipo di annuncio.
     */
    public function etichetta(): string
    {
        return match ($this) {
            self::OffertaAlloggio => 'Offro alloggio',
            self::RicercaAlloggio => 'Cerco alloggio',
            self::RicercaCoinquilino => 'Cerco coinquilino',
            self::Subentro => 'Subentro',
        };
    }
}