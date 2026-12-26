<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\RentRoom\Annuncio;
use App\Services\RentRoom\PubblicazioneAnnunci;
use App\Services\RentRoom\RegolaViolata;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

/**
 * Approvazione degli annunci degli studenti (cercasi coinquilino e subentro) da parte del
 * proprietario dell'appartamento. Approvare vuol dire confermare che lo studente è davvero un 
 * inquilino e rendere l'annuncio visibile; è il momento in cui si applicano le regole di disponibilità
 * rispetto agli annunci di tutti gli altri.
 */
class ApprovazioneAnnunciController extends Controller implements HasMiddleware
{
    /**
     * Permessi verificati prima dei metodi. "annuncio" è il parametro di rotta {annuncio}. 
     * 
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return[
            new Middleware('can:gestisciApprovazioni,' . Annuncio::class, only: ['index']),
            new Middleware('can:approva,annuncio', only: ['approva']),
            new Middleware('can:rifiuta,annuncio', only: ['rifiuta']),
        ];
    }

    /**
     * Elenco degli annunci in attesa sugli appartamenti del proprietario, dal più vecchio.
     * Per ciascuno chiede al Service cosa impedirebbe oggi di approvarlo: in quel caso elenca gli annunci in
     * conflitto, con il pulsante per chiuderli direttamente da lì (il proprietario può chiudere qualunque 
     * annuncio sui propri appartamenti, anche quelli di studenti).
     * 
     * @param Request $request
     * @param PubblicazioneAnnunci $pubblicazione
     * @return View
     */
    public function index(Request $request, PubblicazioneAnnunci $pubblicazione): View
    {
        $annunci = Annuncio::daApprovarePer($request->user('rentroom'))
            ->with(['autore', 'appartamento', 'stanza'])
            ->oldest()
            ->get();

        // id annuncio => {messaggio, annunci} del conflitto, oppure null se approvabile. Una o due query per 
        // annuncio: gli annunci in attesa di un proprietario sono pochi.
        $conflitti = $annunci->mapWithKeys(function (Annuncio $annuncio) use ($pubblicazione) {
            $ostacolo = $pubblicazione->ostacoli($annuncio);

            if ($ostacolo === null) {
                return [$annuncio->id => null];
            }

            // Gli annunci in conflitto si mostrano con autore e stanza.
            $ostacolo->annunci->load(['autore', 'stanza']);

            return [$annuncio->id => ['messaggio' => $ostacolo->messaggio(), 'annunci' => $ostacolo->annunci]];
        });

        return view('rentroom.annunci.approvazioni', compact('annunci', 'conflitti'));
    }

    /**
     * Approva l'annuncio: il Service ripete il controllo di disponibilità (nel frattempo la situazione può
     * essere cambiata), lo rende attivo e fa ripartire la durata da oggi. 
     * 
     * @param Annuncio $annuncio
     * @param PubblicazioneAnnunci $pubblicazione
     * @return RedirectResponse
     */
    public function approva(Annuncio $annuncio, PubblicazioneAnnunci $pubblicazione): RedirectResponse
    {
        try {
            $pubblicazione->approva($annuncio);
        } catch (RegolaViolata $e) {
            return redirect()
                ->route('rentroom.approvazioni.index')
                ->with('errore', 'Non puoi approvare questo annuncio ora. ' .$e->violazione->messaggioConInvito());
        }
        
        return redirect()
            ->route('rentroom.approvazioni.index')
            ->with('messaggio', 'Annuncio approvato: ora è visibile fino al ' . $annuncio->scade_il->format('d/m/Y') . '.');
    }

    /**
     * Rifiuta l'annuncio (es. lo studente non è l'inquilino dell'appartamento).
     * Lo studente lo vede in "I miei annunci" con lo stato 'Rifiutato'. 
     * 
     * @param Annuncio $annuncio
     * @return RedirectResponse
     */
    public function rifiuta(Annuncio $annuncio): RedirectResponse
    {
        $annuncio->rifiuta();
        $annuncio->save();

        return redirect()
            ->route('rentroom.approvazioni.index')
            ->with('messaggio', 'Annuncio rifiutato.');
    }
}
