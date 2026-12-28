<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\ModificaAnnuncioRequest;
use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\PoloUniversitario;
use App\Services\RentRoom\PubblicazioneAnnunci;
use App\Services\RentRoom\RegolaViolata;
use App\Models\RentRoom\Enums\StatoAnnuncio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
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
            new Middleware('can:modifica,annuncio', only:['modifica', 'aggiorna']),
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
     * Form di modifica dell'annuncio. I campi che si possono cambiare dipendono dal tipo (vedi 
     * TipoAnnuncio::campiModificabili()); gli altri si mostrano soltanto, con il motivo.
     * 
     * @param Annuncio $annuncio
     * @return View
     */
    public function modifica(Annuncio $annuncio): View
    {
        $annuncio->load(['appartamento', 'stanza']);

        return view('rentroom.annunci.modifica', [
            'annuncio' => $annuncio,
            // Solo il Cercasi sceglie un polo: gli altri tipi non lo usano.
            'poli' => in_array('polo_preferito_id', $annuncio->tipo->campiModificabili(), true)
                ? PoloUniversitario::orderBy('nome')->get()
                : collect(),
        ]);
    }

    /**
     * Salva le modifiche. Cambiano solo i campi ammessi per il tipo (la Request scarta gli altri); stato e
     * scadenza restano quelli di prima, quindi non serve una nuova approvazione né nuovi controlli.
     *
     * @param ModificaAnnuncioRequest $request
     * @param Annuncio $annuncio
     * @return RedirectResponse
     */
    public function aggiorna(ModificaAnnuncioRequest $request, Annuncio $annuncio): RedirectResponse
    {
        $annuncio->update($request->validated());

        return redirect()
            ->route('rentroom.annunci.miei')
            ->with('messaggio', 'Annuncio aggiornato.')
            ->with('evidenzia', $annuncio->id);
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
        $annuncio->chiudi();
        $annuncio->save();

        return back()->with('messaggio', 'Annuncio chiuso.');
    }

    /**
     * Rinnova l'annuncio: la scadenza diventa oggi più Annuncio::DURATA_GIORNI giorni.
     * Un annuncio scaduto torna visibile, quindi il Service ripete i controlli disponibilità ed
     * i limiti dell'autore: nel frattempo la situazione potrebbe essere cambiata.
     * 
     * @param Annuncio $annuncio
     * @param PubblicazioneAnnunci $pubblicazione
     * @return RedirectResponse
     */
    public function rinnova(Annuncio $annuncio, PubblicazioneAnnunci $pubblicazione): RedirectResponse
    {
        // Una richiesta in approvazione scaduta si reinvia al proprietario: cambiano i testi, non l'operazione.
        $reinvio = $annuncio->stato === StatoAnnuncio::InApprovazione;

        try {
            $pubblicazione->rinnova($annuncio);
        } catch (RegolaViolata $e) {
            return redirect()
                ->route('rentroom.annunci.miei')
                ->with('errore', ($reinvio ? 'Non puoi reinviare questa richiesta. ' : 'Non puoi rinnovare questo annuncio. ')
                    . $e->violazione->messaggioConInvito());
        }

        $scadenza = $annuncio->scade_il->format('d/m/Y');

        return redirect()
            ->route('rentroom.annunci.miei')
            ->with('messaggio', $reinvio
                ? "Richiesta reinviata al proprietario: potrà approvarla fino al {$scadenza}."
                : "Annuncio rinnovato: resterà visibile fino al {$scadenza}.")
            ->with('evidenzia', $annuncio->id);
    }
}
