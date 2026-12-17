<?php

namespace App\Services\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use App\Models\RentRoom\Stanza;
use InvalidArgumentException;

/**
 * Regole anti-doppioni: verifica se un annuncio può diventare attivo senza sovrapporsi a
 * quelli già attivi sullo stesso alloggio. È l'unico punto in cui le regole sono scritte:
 * lo usano la pubblicazione dell'offerta del proprietario, il rinnovo di un annuncio scaduto
 * e (in seguito) l'approvazione degli annunci degli studenti.
 *
 * Regole:
 * - un annuncio attivo sull'intero appartamento esclude tutti gli altri su quell'appartamento;
 * - una stanza offerta per intero esclude altri annunci su quella stanza (anche per posto letto);
 * - in una stanza condivisa, gli annunci per posto letto sono al massimo quanti i posti_letto.
 *
 * Contano solo gli annunci "visibili" (attivi e non scaduti): quelli in approvazione non
 * bloccano nessuno, il controllo si fa quando diventano attivi.
 */
class DisponibilitaAlloggio
{
    /**
     * Cerca un conflitto tra l'annuncio che sta per diventare attivo e quelli già attivi.
     *
     * Da chiamare dentro una transazione che ha bloccato la riga dell'appartamento
     * (lockForUpdate), altrimenti due richieste simultanee potrebbero passare entrambe.
     *
     * @param  Appartamento  $appartamento  l'appartamento dell'annuncio
     * @param  TipologiaAlloggio  $tipologia  cosa si offre: intero, stanza o posto letto
     * @param  Stanza|null  $stanza  la stanza offerta (obbligatoria per stanza e posto letto)
     * @param  Annuncio|null  $escludi  l'annuncio stesso, quando lo si rinnova: non può essere in conflitto con sé
     * @return string|null il messaggio per l'utente se c'è un conflitto, altrimenti null
     */
    public function conflitto(
        Appartamento $appartamento,
        TipologiaAlloggio $tipologia,
        ?Stanza $stanza = null,
        ?Annuncio $escludi = null
    ): ?string {
        if ($tipologia !== TipologiaAlloggio::AppartamentoIntero && $stanza === null) {
            throw new InvalidArgumentException('Per una stanza o un posto letto serve la stanza.');
        }

        // Una sola query: gli annunci già attivi sull'appartamento, con i soli campi che servono.
        $esistenti = Annuncio::visibili()
            ->where('appartamento_id', $appartamento->id)
            ->when($escludi, fn ($query) => $query->whereKeyNot($escludi->getKey()))
            ->get(['id', 'stanza_id', 'tipologia']);

        if ($esistenti->isEmpty()) {
            return null;
        }

        // 1. L'appartamento è già offerto per intero: nessun altro annuncio è ammesso.
        if ($esistenti->contains(fn (Annuncio $a) => $a->tipologia === TipologiaAlloggio::AppartamentoIntero)) {
            return "Questo appartamento ha già un annuncio attivo per l'intero appartamento. Chiudilo prima di continuare.";
        }

        // 2. Per offrire l'intero appartamento non deve esistere nessun altro annuncio attivo.
        if ($tipologia === TipologiaAlloggio::AppartamentoIntero) {
            return "Per offrire l'intero appartamento non devono esserci altri annunci attivi su di esso: chiudili prima.";
        }

        // Da qui in poi si offre una stanza o un posto letto: contano solo gli annunci su quella stanza.
        $suStanza = $esistenti->where('stanza_id', $stanza->id);

        // 3. Stanza offerta per intero: la stanza deve essere libera, anche dai posti letto.
        if ($tipologia === TipologiaAlloggio::Stanza && $suStanza->isNotEmpty()) {
            return 'Questa stanza ha già un annuncio attivo (per la stanza intera o per un suo posto letto). Chiudilo prima di continuare.';
        }

        if ($tipologia === TipologiaAlloggio::PostoLetto) {
            // 4. La stanza è già offerta per intero.
            if ($suStanza->contains(fn (Annuncio $a) => $a->tipologia === TipologiaAlloggio::Stanza)) {
                return 'Questa stanza è già offerta per intero. Chiudi quell\'annuncio prima di offrire un posto letto.';
            }

            // 5. I posti letto con un annuncio attivo non possono superare quelli della stanza.
            $occupati = $suStanza->where('tipologia', TipologiaAlloggio::PostoLetto)->count();

            if ($occupati >= $stanza->posti_letto) {
                return 'Tutti i posti letto di questa stanza hanno già un annuncio attivo. Chiudine uno prima di continuare.';
            }
        }

        return null;
    }
}