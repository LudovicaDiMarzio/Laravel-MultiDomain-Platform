<?php

namespace App\Models\RentRoom\Enums;

/**
 * Che cosa si offre o cosa si cerca: l'intero appartamento, una stanza o un posto letto.
 * Nota: il posto letto non ha un Model proprio; è un letto di una stanza (il numero di 
 * letti sta in Stanza::posti_letto) e si affitta ad un prezzo sui, riferito al singolo posto.
 */
enum TipologiaAlloggio: string
{
    case AppartamentoIntero = 'appartamento_intero';
    case Stanza = 'stanza';
    case PostoLetto = 'posto_letto';

    /**
     * Testo da mostrare all'utente per questa tipologia.
     */
    public function etichetta(): string
    {
        return match ($this) {
            self::AppartamentoIntero => 'Appartamento intero',
            self::Stanza => 'Stanza',
            self::PostoLetto => 'Posto letto',
        };
    }
}