<?php

namespace App\Services\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use App\Models\RentRoom\Stanza;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

/**
 * Regole anti-doppioni: verifica se un annuncio può diventare attivo senza sovrapporsi a
 * quelli già attivi sullo stesso alloggio. È l'unico punto in cui le regole sono scritte:
 * lo usano la pubblicazione dell'offerta del proprietario, il rinnovo di un annuncio scaduto
 * e l'approvazione degli annunci degli studenti.
 *
 * Regole:
 * - un annuncio attivo sull'intero appartamento esclude tutti gli altri su quell'appartamento;
 * - una stanza offerta per intero esclude altri annunci su quella stanza (anche per posto letto);
 * - in una stanza condivisa, gli annunci per posto letto sono al massimo quanti i posti_letto.
 *
 * Contano solo gli annunci "visibili" (attivi e non scaduti): quelli in approvazione non
 * bloccano nessuno, il controllo si fa quando diventano attivi.
 *
 * I messaggi descrivono soltanto il conflitto, senza dire cosa fare: l'invito a chiudere
 * l'altro annuncio lo aggiunge chi chiama, a seconda di dove si trova l'utente.
 */
class DisponibilitaAlloggio
{
    /**
     * Cerca un conflitto e restituisce solo il messaggio, per chi non ha bisogno di sapere
     * quali annunci lo causano (pubblicazione, rinnovo, avviso allo studente).
     *
     * @param  Appartamento  $appartamento  l'appartamento dell'annuncio
     * @param  TipologiaAlloggio  $tipologia  cosa si offre: intero, stanza o posto letto
     * @param  Stanza|null  $stanza  la stanza offerta (obbligatoria per stanza e posto letto)
     * @param  Annuncio|null  $escludi  l'annuncio stesso, quando lo si rinnova o approva: non è in conflitto con sé
     * @return string|null il messaggio per l'utente se c'è un conflitto, altrimenti null
     */
    public function conflitto(
        Appartamento $appartamento,
        TipologiaAlloggio $tipologia,
        ?Stanza $stanza = null,
        ?Annuncio $escludi = null
    ): ?string {
        return $this->dettaglioConflitto($appartamento, $tipologia, $stanza, $escludi)['messaggio'] ?? null;
    }

    /**
     * Cerca un conflitto e restituisce il messaggio insieme agli annunci che lo causano:
     * serve alla pagina di approvazione, per mostrare al proprietario cosa deve chiudere.
     *
     * Da chiamare, quando l'esito decide un salvataggio, dentro una transazione che ha bloccato
     * la riga dell'appartamento (lockForUpdate), altrimenti due richieste simultanee potrebbero
     * passare entrambe.
     *
     * @param  Appartamento  $appartamento
     * @param  TipologiaAlloggio  $tipologia
     * @param  Stanza|null  $stanza
     * @param  Annuncio|null  $escludi
     * @return array{messaggio: string, annunci: Collection<int, Annuncio>}|null  null se non ci sono conflitti
     */
    public function dettaglioConflitto(
        Appartamento $appartamento,
        TipologiaAlloggio $tipologia,
        ?Stanza $stanza = null,
        ?Annuncio $escludi = null
    ): ?array {
        if ($tipologia !== TipologiaAlloggio::AppartamentoIntero && $stanza === null) {
            throw new InvalidArgumentException('Per una stanza o un posto letto serve la stanza.');
        }

        // Una sola query: gli annunci già attivi sull'appartamento.
        $esistenti = Annuncio::visibili()
            ->where('appartamento_id', $appartamento->id)
            ->when($escludi, fn ($query) => $query->whereKeyNot($escludi->getKey()))
            ->get();

        if ($esistenti->isEmpty()) {
            return null;
        }

        // 1. L'appartamento è già offerto per intero: nessun altro annuncio è ammesso.
        $interi = $esistenti->where('tipologia', TipologiaAlloggio::AppartamentoIntero);

        if ($interi->isNotEmpty()) {
            return $this->conflittoCon("L'appartamento è già offerto per intero.", $interi);
        }

        // 2. Per offrire l'intero appartamento non deve esistere nessun altro annuncio attivo.
        if ($tipologia === TipologiaAlloggio::AppartamentoIntero) {
            return $this->conflittoCon('Per offrire l\'intero appartamento non devono esserci altri annunci attivi sullo stesso appartamento.', $esistenti);
        }

        // Da qui in poi si offre una stanza o un posto letto: contano solo gli annunci su quella stanza.
        $suStanza = $esistenti->where('stanza_id', $stanza->id);

        // 3. Stanza offerta per intero: la stanza deve essere libera, anche dai posti letto.
        if ($tipologia === TipologiaAlloggio::Stanza && $suStanza->isNotEmpty()) {
            return $this->conflittoCon('Questa stanza ha già un annuncio attivo (per la stanza intera o per un suo posto letto).', $suStanza);
        }

        if ($tipologia === TipologiaAlloggio::PostoLetto) {
            // 4. La stanza è già offerta per intero.
            $stanzeIntere = $suStanza->where('tipologia', TipologiaAlloggio::Stanza);

            if ($stanzeIntere->isNotEmpty()) {
                return $this->conflittoCon('Questa stanza è già offerta per intero.', $stanzeIntere);
            }

            // 5. I posti letto con un annuncio attivo non possono superare quelli della stanza.
            $postiLetto = $suStanza->where('tipologia', TipologiaAlloggio::PostoLetto);

            if ($postiLetto->count() >= $stanza->posti_letto) {
                return $this->conflittoCon('Tutti i posti letto di questa stanza hanno già un annuncio attivo.', $postiLetto);
            }
        }

        return null;
    }

    /**
     * Costruisce il risultato di un conflitto: il messaggio e gli annunci che lo causano.
     *
     * @param  string  $messaggio
     * @param  Collection<int, Annuncio>  $annunci
     * @return array{messaggio: string, annunci: Collection<int, Annuncio>}
     */
    private function conflittoCon(string $messaggio, Collection $annunci): array
    {
        return ['messaggio' => $messaggio, 'annunci' => $annunci];
    }
}
