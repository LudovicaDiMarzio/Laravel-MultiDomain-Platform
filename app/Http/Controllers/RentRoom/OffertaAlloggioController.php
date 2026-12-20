<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\OffertaAlloggioRequest;
use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\StatoAnnuncio;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use App\Services\RentRoom\DisponibilitaAlloggio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pubblicazione dell'offerta di un alloggio da parte di un proprietario 
 * (annuncio di tipo 'offerta_alloggio'). L'annuncio nasce attivo, senza bisogno di 
 * approvazione, e scade dopo Annuncio::DURATA_GIORNI giorni (rinnovabile da "I miei annunci").
 */
class OffertaAlloggioController extends Controller
{
    /**
     * Permessi verificati prima dei metodi e prima della validazione: solo i proprietari.
     * 
     * @return array<int, Middleware>
     */
    public static function middlware(): array 
    {
        return [
            new Middleware('can:creaOfferta,' . Annuncio::class),
        ];
    }

    /**
     * Mostra il form di pubblicazione. Chi non ha ancora appartamenti viene mandato a inserirne
     * uno, perché un'offerta riguarda sempre un appartamento.
     *
     * @param Request  $request
     * @param DisponibilitaAlloggio $disponibilita
     * @return View|RedirectResponse
     */
    public function create(Request $request, DisponibilitaAlloggio $disponibilita): View|RedirectResponse
    {
        // Appartamenti dell'utente con le stanze: la scelta della stanza dipende dall'appartamento.
        $appartamenti = $request->user('rentroom')->appartamenti()
            ->with('stanze')
            ->orderBy('indirizzo')
            ->get();

        if ($appartamenti->isEmpty()) {
            return redirect()
                ->route('rentroom.appartamenti.create')
                ->with('errore', 'Per pubblicare un annuncio devi prima inserire un appartamento.');
        }

        // Cosa si può ancora offrire su ogni appartamento (id appartamento => opzioni): il form disabilita le scelte in conflitto.
        $opzioni = $appartamenti
            ->mapWithKeys(fn (Appartamento $appartamento) => [$appartamento->id => $disponibilita->opzioni($appartamento)])
            ->all();

        return view('rentroom.annunci.offerta', compact('appartamenti', 'opzioni'));
    }

    /**
     * Pubblica l'annuncio, dopo aver verificato che non si sovrapponga ad altri già attivi.
     *
     * @param  OffertaAlloggioRequest  $request
     * @param  DisponibilitaAlloggio  $disponibilita
     * @return RedirectResponse
     */
    public function store(OffertaAlloggioRequest $request, DisponibilitaAlloggio $disponibilita): RedirectResponse
    {
        $dati = $request->validated();
        $utente = $request->user('rentroom');
        $tipologia = TipologiaAlloggio::from($dati['tipologia']);

        // Per l'appartamento intero la stanza non ha senso: anche se arrivasse dal form, si ignora.
        if ($tipologia === TipologiaAlloggio::AppartamentoIntero) {
            $dati['stanza_id'] = null;
        }

        $annuncio = DB::connection('rentroom')->transaction(
            function () use ($dati, $utente, $tipologia, $disponibilita): Annuncio {
                // Blocca la riga dell'appartamento fino alla fine della transazione: due pubblicazioni
                // simultanee sullo stesso appartamento vengono eseguite una dopo l'altra, quindi la
                // seconda vede l'annuncio della prima e il controllo anti-doppioni vale davvero.
                $appartamento = Appartamento::whereKey($dati['appartamento_id'])->lockForUpdate()->firstOrFail();

                $stanza = ! empty($dati['stanza_id'])
                    ? $appartamento->stanze()->findOrFail($dati['stanza_id'])
                    : null;

                $conflitto = $disponibilita->conflitto($appartamento, $tipologia, $stanza);

                if ($conflitto !== null) {
                    // Lanciando ValidationException la transazione viene annullata e Laravel riporta
                    // l'utente al form con i dati inseriti e l'errore sotto "Cosa offri".
                    throw ValidationException::withMessages(['tipologia' => $conflitto . ' Chiudi prima l\'annuncio in conflitto.']);
                }

                // make() imposta autore_id dalla relazione; tipo, stato e scadenza sono decisi dal sistema
                // (non sono in $fillable, quindi non possono arrivare dal form).
                $annuncio = $utente->annunci()->make($dati);
                $annuncio->tipo = TipoAnnuncio::OffertaAlloggio;
                $annuncio->stato = StatoAnnuncio::Attivo;
                $annuncio->scade_il = today()->addDays(Annuncio::DURATA_GIORNI);
                $annuncio->save();

                return $annuncio;
            }
        );

        return redirect()
            ->route('rentroom.annunci.miei')
            ->with('messaggio', 'Annuncio pubblicato con successo! Resterà visibile fino al ' . $annuncio->scade_il->format('d/m/Y') . '.')
            ->with('evidenzia', $annuncio->id);
    }
}
