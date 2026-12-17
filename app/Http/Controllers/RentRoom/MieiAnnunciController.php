<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\StatoAnnuncio;
use App\Services\RentRoom\DisponibilitaAlloggio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Pagina "I miei annunci": elenco degli annunci dell'utente loggato, con chiusura e rinnovo.
 * Vale per studenti e proprietari.
 */
class MieiAnnunciController extends Controller implements HasMiddleware
{
    /**
     * Permessi verificati prima dei metodi.
     * "annuncio" è il parametro di rotta {annuncio} che Laravel trasforma nel Model (route model binding).
     * 
     * @return array<int, Middleware>
     */
    public static function middleware(): array 
    {
        return [
            new Middleware('can:viewAny,' . Annuncio::class, only: ['index']),
            new Middleware('can:chiudi,annuncio', only: ['chiudi']),
            new Middleware('can:rinnova,annuncio', only: ['rinnova']),
        ];
    }

    /**
     * Elenco degli annunci dell'utente, dal più recente.
     * 
     * @param Request $request
     * @return View
     */
    public function index(Request $request): View
    {
        $annunci = $request->user('rentroom')->annunci()
            ->with(['appartamento', 'stanza'])
            ->latest()
            ->get();

        return view('rentroom.annunci.miei', compact('annunci'));
    }

    /**
     * Chiude l'annuncio: non è più visibile e smette di occupare l'alloggio.
     * L'annuncio non viene eliminato, resta nello storico dell'utente.
     * 
     * @param Annuncio $annuncio
     * @return RedirectResponse
     */
    public function chiudi(Annuncio $annuncio): RedirectResponse
    {
        $annuncio->stato = StatoAnnuncio::Chiuso;
        $annuncio->save();

        return redirect()
            ->route('rentroom.annunci.miei')
            ->with('messaggio', 'Annuncio chiuso.');
    }

    /**
     * Rinnova l'annuncio: la scadenza diventa oggi più Annuncio::DURATA_GIORNI giorni.
     * Un annuncio scaduto torna visibile, quindi il rinnovo ripete il controllo anti-doppioni:
     * nel frattempo potrebbe essere stato pubblicato un altro annuncio sullo stesso alloggio.
     * 
     * @param Annuncio $annuncio
     * @param DisponibilitaAlloggio $disponibilita
     * @return RedirectResponse
     */
    public function rinnova(Annuncio $annuncio, DisponibilitaAlloggio $disponibilita): RedirectResponse
    {
        // La transazione restituisce il messaggio di conflitto, oppure null se il rinnovo è riuscito.
        $conflitto = DB::connection('rentroom')->transaction(
            function () use ($annuncio, $disponibilita): ?string {
                // Le ricerche di alloggio non hanno un appartamento: nessun conflitto possibile.
                if ($annuncio->appartamento_id !== null) {
                    // Blocco della riga dell'appartamento, come nella pubblicazione.
                    $appartamento = Appartamento::whereKey($annuncio->appartamento_id)->lockForUpdate()->firstOrFail();

                    $conflitto = $disponibilita->conflitto($appartamento, $annuncio->tipologia, $annuncio->stanza, $annuncio);

                    if ($conflitto !== null) {
                        return $conflitto;
                    }
                }

                $annuncio->scade_il = today()->addDays(Annuncio::DURATA_GIORNI);
                $annuncio->save();

                return null;
            }
        );

        if ($conflitto !== null) {
            return redirect()
                ->route('rentroom.annunci.miei')
                ->with('errore', 'Non puoi rinnovare questo annuncio. ' . $conflitto);
        }

        return redirect()
            ->route('rentroom.annunci.miei')
            ->with('messaggio', 'Annuncio rinnovato: resterà visibile fino al ' . $annuncio->scade_il->format('d/m/Y') . '.');
    }
}
