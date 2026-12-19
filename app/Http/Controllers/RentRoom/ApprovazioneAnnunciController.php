<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\StatoAnnuncio;
use App\Services\RentRoom\DisponibilitaAlloggio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Approvazione degli annunci degli studenti (cercasi coinquilino e subentro) da parte del
 * proprietario dell'appartamento. Approvare vuol dire confermare che lo studente è davvero un 
 * inquilino e rendere l'annuncio visibile; è il momento in cui si applicano le regole anti-doppioni
 * per gli annunci degli studenti.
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
     * Per ciascuno calcola se oggi si potrebbe approvare o se ci sono annunci in conflitto:
     * in quel caso li elenca, con il pulsante per chiuderli direttamente da lì
     * (il proprietario può chiudere qualunque annuncio sui propri appartamenti, anche quelli di studenti).
     * 
     * @param Request $request
     * @param DisponibilitaAlloggio $disponibilita
     * @return View
     */
    public function index(Request $request, DisponibilitaAlloggio $disponibilita): View
    {
        $annunci = Annuncio::aperti()
            ->where('stato', StatoAnnuncio::InApprovazione->value)
            ->whereHas('appartamento', fn ($query) => $query->where('proprietario_id', $request->user('rentroom')->id))
            ->with(['autore', 'appartamento', 'stanza'])
            ->oldest()
            ->get();

        // id annuncio => messaggio di conflitto (null se approvabile). Una query per annuncio:
        // gli annunci in attesa di un proprietario sono pochi.
        $conflitti = $annunci->mapWithKeys(function (Annuncio $annuncio) use ($disponibilita) {
            $dettaglio = $disponibilita->dettaglioConflitto($annuncio->appartamento, $annuncio->tipologia, $annuncio->stanza, $annuncio);

            // Gli annunci in conflitto si mostrano con autore e stanza: se c'è un conflitto, li carica insieme.
            if ($dettaglio !== null) {
                $dettaglio['annunci']->load(['autore', 'stanza']);
            }

            return [$annuncio->id => $dettaglio];
        });

        return view('rentroom.annunci.approvazioni', compact('annunci', 'conflitti'));
    }

    /**
     * Approva l'annuncio: ripete il controllo anti-doppioni (nel frattempo la situazione può
     * essere cambiata), lo rende attivo e fa ripartire la durata da oggi. 
     * 
     * @param Annuncio $annuncio
     * @param DisponibilitaAlloggio $disponibilita
     * @return RedirectResponse
     */
    public function approva(Annuncio $annuncio, DisponibilitaAlloggio $disponibilita): RedirectResponse
    {
        // La transazione restituisce il messaggio di conflitto, oppure null se l'approvazione è risucita.
        $conflitto = DB::connection('rentroom')->transaction(
            function () use ($annuncio, $disponibilita): ?string {
                // Blocco della riga dell'appartamento, come nella pubblicazione dell'offerta.
                $appartamento = Appartamento::whereKey($annuncio->appartamento_id)->lockForUpdate()->firstOrFail();

                $conflitto = $disponibilita->conflitto($appartamento, $annuncio->tipologia, $annuncio->stanza, $annuncio);

                if ($conflitto !== null) {
                    return $conflitto;
                }

                $annuncio->stato = StatoAnnuncio::Attivo;
                // Dalla richiesta all'approvazione possono passare giorni: la durata risparte da ora.
                $annuncio->scade_il = today()->addDays(Annuncio::DURATA_GIORNI);
                $annuncio->save();

                return null;
            }
        );

        if ($conflitto !== null) {
            return redirect()
                ->route('rentroom.approvazioni.index')
                ->with('errore', 'Non puoi approvare questo annuncio ora. ' . $conflitto);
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
        $annuncio->stato = StatoAnnuncio::Rifiutato;
        $annuncio->save();

        return redirect()
            ->route('rentroom.approvazioni.index')
            ->with('messaggio', 'Annuncio rifiutato.');
    }
}
