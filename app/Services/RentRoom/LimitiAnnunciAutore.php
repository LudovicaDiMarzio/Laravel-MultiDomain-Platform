<?php

namespace App\Services\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use App\Models\RentRoom\Stanza;
use App\Models\RentRoom\Utente;
use InvalidArgumentException;

/**
 * Limiti agli annunci aperti di uno stesso studente: evita che mandi più volte lo stesso annuncio
 * o annunci che si contraddicono. Dipendono solo dai dati dello studente, per questo si
 * controllano subito, quando invia il form, e non all'approvazione.
 * Complementare a DisponibilitaAlloggio, che invece guarda gli annunci di tutti sullo stesso alloggio.
 *
 * Contano gli annunci "aperti" dell'autore (attivi o in approvazione, non scaduti). Regole:
 * - un solo cercasi aperto alla volta;
 * - un solo subentro aperto alla volta (si lascia un solo posto, il proprio);
 * - coinquilino e subentro aperti devono riguardare lo stesso appartamento (si vive in un solo alloggio); TODO: DA RIVEDERE
 * - subentro e cercasi coinquilino possono convivere, ricerca alloggio e cercasi coinquilino no. TODO: DA AGGIUNGERE QUESTO CONTROLLO
 * - una stanza offerta per intero non può avere un altro annuncio dello stesso autore;
 * - i posti letto offerti dallo stesso autore in una stanza sono al massimo posti_letto - 1: chi offre 
 *   un posto letto sta occupando uno dei posti di quella stanza.
 * 
 * I messaggi descrivono soltanto il limit: l'invito a chiudere l'altro annuncio lo aggiunge chi chiama.
 */
class LimitiAnnunciAutore
{
    /**
     * Cerca un conflitto tra il nuovo annuncio e gli altri annunci aperti dello stesso autore.
     *
     * @param  Utente  $autore  lo studente che pubblica
     * @param  TipoAnnuncio  $tipo  cercasi, coinquilino o subentro
     * @param  Appartamento|null  $appartamento  obbligatorio per coinquilino e subentro
     * @param  TipologiaAlloggio|null  $tipologia  stanza o posto letto (per coinquilino e subentro)
     * @param  Stanza|null  $stanza  obbligatoria per coinquilino e subentro
     * @param  Annuncio|null  $escludi  l'annuncio stesso, quando lo si rinnova: non è in conflitto con sé
     * @return string|null il messaggio per l'utente se c'è un conflitto, altrimenti null
     */
    public function conflitto(
        Utente $autore,
        TipoAnnuncio $tipo,
        ?Appartamento $appartamento = null,
        ?TipologiaAlloggio $tipologia = null,
        ?Stanza $stanza = null,
        ?Annuncio $escludi = null
    ): ?string {
        $conAlloggio = $tipo !== TipoAnnuncio::RicercaAlloggio;

        if ($conAlloggio && ($appartamento === null || $stanza === null || $tipologia === null)) {
            throw new InvalidArgumentException('Coinquilino e subentro richiedono appartamento, stanza e tipologia.');
        }

        // Una sola query: gli altri annunci aperti dell'autore, con i soli campi che servono.
        $altri = Annuncio::aperti()
            ->where('autore_id', $autore->id)
            ->when($escludi, fn ($query) => $query->whereKeyNot($escludi->getKey()))
            ->get(['id', 'tipo', 'appartamento_id', 'stanza_id', 'tipologia']);

        if ($altri->isEmpty()) {
            return null;
        }

        // Cercasi e subentro: uno solo aperto alla volta.
        if ($tipo === TipoAnnuncio::RicercaAlloggio && $altri->contains(fn (Annuncio $a) => $a->tipo === $tipo)) {
            return 'Hai già un annuncio Cercasi aperto.';
        }

        if ($tipo === TipoAnnuncio::Subentro && $altri->contains(fn (Annuncio $a) => $a->tipo === $tipo)) {
            return 'Hai già un annuncio di subentro aperto.';
        }

        if (! $conAlloggio) {
            return null;
        }

        // Gli annunci dello studente collegati a un appartamento (il cercasi non ne ha).
        $suAppartamenti = $altri->whereIn('tipo', [TipoAnnuncio::RicercaCoinquilino, TipoAnnuncio::Subentro]);

        // Uno studente vive in un solo appartamento: tutti i suoi annunci aperti devono riguardare quello.
        if ($suAppartamenti->contains(fn (Annuncio $a) => (int) $a->appartamento_id !== $appartamento->id)) {
            return 'Hai già un annuncio aperto per un altro appartamento: si vive in un solo alloggio.';
        }

        $suStanza = $suAppartamenti->where('stanza_id', $stanza->id);

        // Stanza offerta per intero: nessun altro annuncio dello stesso autore su quella stanza.
        if ($tipologia === TipologiaAlloggio::Stanza && $suStanza->isNotEmpty()) {
            return 'Hai già un annuncio aperto per questa stanza.';
        }

        if ($tipologia === TipologiaAlloggio::PostoLetto) {
            // Non si offre un posto letto se si sta già offrendo l'intera stanza.
            if ($suStanza->contains(fn (Annuncio $a) => $a->tipologia === TipologiaAlloggio::Stanza)) {
                return 'Stai già offrendo questa stanza per intero.';
            }

            // Chi offre un posto letto occupa uno dei posti della stanza: ne restano al massimo
            // posti_letto - 1 da offrire. Es. stanza da 3 posti: al massimo 2 annunci.
            $postiOffribili = $stanza->posti_letto - 1;
            $postiGiaOfferti = $suStanza->where('tipologia', TipologiaAlloggio::PostoLetto)->count();

            if ($postiGiaOfferti >= $postiOffribili) {
                return 'Hai già pubblicato un annuncio per ogni posto letto libero di questa stanza (uno dei posti è il tuo).';
            }
        }

        return null;
    }
}