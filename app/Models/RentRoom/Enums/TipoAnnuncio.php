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

    /**
     * Tipi di annuncio che offrono un alloggio o un posto, quindi hanno un appartamento.
     * Quelli che mancano (ricerca_alloggio) sono richieste di chi cerca casa.
     * La home ne ha bisogno perché le card con foto, prezzo e appartamento valgono solo per i primi,
     * mentre le ricerche si mostrano come persone. Il vantaggio di averlo nell'enum è che l'info su
     * quali tipi di annuncio hanno un appartamento è scritto in un unico punto.
     *
     * @return list<self> un elenco di oggetti enum, non di stringhe
     */
    public static function conAlloggio(): array
    {
        return [self::OffertaAlloggio, self::RicercaCoinquilino, self::Subentro];
    }

        /**
     * Indica se l'annuncio, per essere pubblicato, deve essere approvato dal proprietario dell'appartamento.
     * È l'unico punto che lo dice: lo stato iniziale e i campi modificabili ne derivano.
     */
    public function richiedeApprovazione(): bool
    {
        return in_array($this, [self::RicercaCoinquilino, self::Subentro], true);
    }

    /**
     * I campi che l'autore può modificare dopo la pubblicazione. Restano fuori quelli su cui lavorano le regole;
     * per i tipi approvati dal proprietario restano fuori anche le condizioni economiche e la disponibilità.
     *
     * @return list<string>
     */
    public function campiModificabili(): array
    {
        $testi = ['titolo', 'descrizione'];

        if ($this->richiedeApprovazione()) {
            return $testi;
        }

        return match ($this) {
            self::OffertaAlloggio => [...$testi, 'prezzo_mensile', 'spese_incluse', 'deposito_cauzionale', 'disponibile_dal'],
            default => [...$testi, 'tipologia', 'polo_preferito_id', 'prezzo_mensile', 'disponibile_dal'],
        };
    }

    /**
     * Parte dell'indirizzo web che identifica il tipo (es. /annunci/nuovo/cercasi).
     */
    public function slug(): string
    {
        return match ($this) {
            self::OffertaAlloggio => 'offerta',
            self::RicercaAlloggio => 'cercasi',
            self::RicercaCoinquilino => 'coinquilino',
            self::Subentro => 'subentro',
        };
    }

    /**
     * Operazione inversa di slug(): il tipo corrispondente, oppure null se il valore non esiste.
     */
    public static function daSlug(string $slug): ?self
    {
        foreach(self::cases() as $tipo) {
            if ($tipo->slug() === $slug) {
                return $tipo;
            }
        }

        return null;
    }
}