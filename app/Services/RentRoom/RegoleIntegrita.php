<?php

namespace App\Services\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use Illuminate\Support\Collection;

/**
 * Regole I: una modifica alla struttura di un appartamento non può invalidare gli annunci già aperti
 * (attivi o in approvazione, non scaduti). È la direzione opposta delle altre regole: lì un annuncio
 * entra in un insieme, qui cambia il contenitore.
 *
 * La classe è pura: riceve i dati già caricati e restituisce una Violazione, oppure null. Non apre
 * transazioni: chi la chiama blocca l'appartamento, carica gli annunci aperti (Annuncio::aperti()->diAppartamento())
 * e salva solo se non ci sono violazioni.
 */
class RegoleIntegrita
{
    /**
     * I1: non si elimina un appartamento con annunci aperti.
     *
     * @param  Appartamento  $appartamento
     * @param  Collection<int, Annuncio>  $aperti  gli annunci aperti dell'appartamento
     * @return Violazione|null
     */
    public function perEliminazione(Appartamento $appartamento, Collection $aperti): ?Violazione
    {
        $suAppartamento = $aperti->where('appartamento_id', $appartamento->id);

        if ($suAppartamento->isEmpty()) {
            return null;
        }

        return new Violazione(CodiceViolazione::AppartamentoConAnnunciAperti, $suAppartamento);
    }

    /**
     * I2 e I3: la nuova composizione delle stanze non invalida gli annunci aperti.
     * - I2: non si rimuove una stanza con annunci aperti;
     * - I3: i posti letto di una stanza non scendono sotto il numero di annunci aperti per posto letto,
     *   né sotto 2 se ce n'è almeno uno (un posto letto esiste solo in una stanza condivisa).
     * Restituisce la prima violazione, scorrendo le stanze come sono salvate.
     *
     * @param  Appartamento  $appartamento  con le stanze salvate già caricate (relazione "stanze")
     * @param  array<int, array<string, mixed>>  $stanzeInviate  le stanze del form: 'id' (vuoto per le nuove) e 'posti_letto'
     * @param  Collection<int, Annuncio>  $aperti  gli annunci aperti dell'appartamento
     * @return Violazione|null
     */
    public function perModifica(Appartamento $appartamento, array $stanzeInviate, Collection $aperti): ?Violazione
    {
        $aperti = $aperti->where('appartamento_id', $appartamento->id);

        // Le stanze inviate che esistono già, per id (quelle senza id sono stanza nuove, che non possono ancora avere annunci).
        $inviate = collect($stanzeInviate)
            ->filter(fn (array $stanza) => ! empty($stanza['id']))
            ->keyBy(fn (array $stanza) => (int) $stanza['id']);

        foreach ($appartamento->stanze as $stanza) {
            $suStanza = $aperti->where('stanza_id', $stanza->id);

            // I2: una stanza salvata che non è più nel form viene rimossa.
            if (! $inviate->has($stanza->id)) { // Se la stanza salvata non compare più nel form, la si sta rimuovando
                if ($suStanza->isNotEmpty()) {
                    return new Violazione(CodiceViolazione::StanzaConAnnunciAperti, $suStanza, ['stanza' => $stanza->nome]);
                }

                continue;
            }

            // Da qui in poi la stanza è stata mantenuta, quindi può cambiare solo il numero di posti.

            // I3: i posti letto non scendono sotto gli annunci per posto letto aperti.
            $postiLetto = $suStanza->where('tipologia', TipologiaAlloggio::PostoLetto);

            if ($postiLetto->isEmpty()) {
                continue;
            }

            $minimo = $this->minimoPostiLetto($suStanza);

            if ((int) $inviate[$stanza->id]['posti_letto'] < $minimo) {
                return new Violazione(CodiceViolazione::PostiLettoSottoAnnunci, $postiLetto, [
                    'stanza' => $stanza->nome,
                    'count' => $postiLetto->count(), // scegli singolare o plurale del testo
                    'minimo' => $minimo,
                ]);
            }
        }

        return null;
    }

    /**
     * I vincoli che gli annunci aperti pongono alle stanze, per il form di modifica dell'appartamento.
     * Per ogni stanza con almeno un annuncio aperto dice quanti sono e quanti posti letto deve avere almeno.
     * Una stanza che non compare nel risultato non ha vincoli: si può rimuovere e ridurre a piacere.
     * 
     * Il form la usa per disattivare "Rimuovi" (I2) e fissare il minimo dei posti letto (I3). Sono le stesse
     * regole che perModifica() applica al salvataggio, con lo stesso calcolo, quindi non possono contraddirsi.
     * 
     * @param Appartamento $appartamento
     * @param Collection<int, Annuncio> $aperti gli annunci aperti dell'appartamento
     * @return array<int, array{annunci: int, minimo_posti: int}> indicizzato per id della stanza
     */
    public function vincoliDelleStanze(Appartamento $appartamento, Collection $aperti): array
    {
        return $aperti
            ->where('appartamento_id', $appartamento->id)
            ->whereNotNull('stanza_id')
            ->groupBy('stanza_id')
            ->map(fn (Collection $suStanza) => [
                'annunci' => $suStanza->count(),
                'minimo_posti' => $this->minimoPostiLetto($suStanza),
            ])
            ->all();
    }

    /**
     * Il minimo di posti letto si una stanza (I3), dati i suoi annunci aperti: 1 se non ce ne sono per posto
     * letto; altrimenti tanti quanti sono, e comunque almeno 2, perché un posto esiste solo in una
     * stanza condivisa.
     * 
     * @param Collection<int, Annuncio> $suStanza gli annunci aperti di una sola stanza
     * @return int
     */
    private function minimoPostiLetto(Collection $suStanza): int
    {
        $numero = $suStanza->where('tipologia', TipologiaAlloggio::PostoLetto)->count();

        return $numero === 0 ? 1 : max($numero, 2);
    }
}
