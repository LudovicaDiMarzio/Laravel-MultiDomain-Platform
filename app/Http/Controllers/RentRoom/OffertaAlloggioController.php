<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\OffertaAlloggioRequest;
use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Services\RentRoom\PubblicazioneAnnunci;
use App\Services\RentRoom\RegolaViolata;
use App\View\RentRoom\ScelteAlloggio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

/**
 * Pubblicazione dell'offerta di un alloggio da parte di un proprietario (annuncio di tipo 'offerta_alloggio'). 
 * L'annuncio nasce attivo, senza bisogno di approvazione, e scade dopo Annuncio::DURATA_GIORNI giorni 
 * (rinnovabile da "I miei annunci").
 * 
 * Il controller si limita a HTTP: legge la richiesta, chiede le scelte del form a ScelteAlloggio ed
 * affida la pubblicazione a PubblicazioneAnnunci, che applica le regole di business.
 */
class OffertaAlloggioController extends Controller implements HasMiddleware
{
    /**
     * Permessi verificati prima dei metodi e prima della validazione: solo i proprietari.
     * 
     * @return array<int, Middleware>
     */
    public static function middleware(): array 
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
     * @param ScelteAlloggio $scelte
     * @return View|RedirectResponse
     */
    public function create(Request $request, ScelteAlloggio $scelte): View|RedirectResponse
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

        // Cosa si può ancora offrire su ogni appartamento (id appartamento => scelte): il form disabilita 
        // le scelte che le regole non permettono, spiegandone il motivo.
        $opzioni = $appartamenti
            ->mapWithKeys(fn (Appartamento $appartamento) => [$appartamento->id => $scelte->perProprietario($appartamento)])
            ->all();

        $blocco = $scelte->bloccoProprietario($opzioni);

        return view('rentroom.annunci.offerta', compact('appartamenti', 'opzioni', 'blocco'));
    }

    /**
     * Pubblica l'annuncio. Se una regola id business non è rispettata torna al form con il motivo.
     *
     * @param  OffertaAlloggioRequest  $request
     * @param  PubblicazioneAnnunci  $pubblicazione
     * @return RedirectResponse
     */
    public function store(OffertaAlloggioRequest $request, PubblicazioneAnnunci $pubblicazione): RedirectResponse
    {
        try {
            $annuncio = $pubblicazione->pubblica(
                $request->user('rentroom'),
                TipoAnnuncio::OffertaAlloggio,
                $request->validated()
            );
        } catch (RegolaViolata $e) {
            return back()->withInput()->withErrors([$e->violazione->errori()]);
        }

        return redirect()
            ->route('rentroom.annunci.miei')
            ->with('messaggio', 'Annuncio pubblicato con successo! Resterà visibile fino al ' . $annuncio->scade_il->format('d/m/Y') . '.')
            ->with('evidenzia', $annuncio->id);
    }
}
