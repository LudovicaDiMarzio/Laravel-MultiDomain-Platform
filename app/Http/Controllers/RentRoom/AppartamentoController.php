<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\AppartamentoRequest;
use App\Models\RentRoom\Appartamento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Gestione degli appartamenti inseriti dall'utente: elenco, creazione, modifica, eliminazione.
 * Le rotte sono nel gruppo "auth:rentroom + verified". Chi può modificare o eliminare un
 * appartamento lo decide AppartamentoPolicy (Gate::authorize risponde errore 403 se non è permesso).
 */
class AppartamentoController extends Controller
{
    /**
     * Elenco "I miei appartamenti", con il numero di stanze e di posti letto di ciascuno.
     */
    public function index(Request $request): View
    {
        $appartamenti = $request->user('rentroom')->appartamenti()
            ->withCount('stanze')
            ->withSum('stanze as posti_letto_totali', 'posti_letto')
            ->latest()
            ->get();

        return view('rentroom.appartamenti.index', compact('appartamenti'));
    }

    /**
     * Mostra il form per inserire un appartamento.
     */
    public function create(): View
    {
        Gate::authorize('create', Appartamento::class);

        // Appartamento non salvato: la vista del form ne usa i valori come predefiniti.
        $appartamento = new Appartamento(['citta' => "L'Aquila", 'numero_bagni' => 1]);

        return view('rentroom.appartamenti.form', compact('appartamento'));
    }

    /**
     * Salva un appartamento nuovo, inserito dall'utente loggato.
     */
    public function store(AppartamentoRequest $request): RedirectResponse
    {
        Gate::authorize('create', Appartamento::class);

        // Creato dalla relazione dell'utente: inserito_da_id si imposta da solo.
        $appartamento = $request->user('rentroom')->appartamenti()->create($request->validated());

        return redirect()
            ->route('rentroom.appartamenti.index', $appartamento)
            ->with('messaggio', 'Appartamento creato.');
    }

    /**
     * Mostra il form per modificare un appartamento.
     * Nota: {appartamento} nell'indirizzo viene trasformato da Laravel nel Model (route model binding).
     */
    public function edit(Appartamento $appartamento): View
    {
        Gate::authorize('update', $appartamento);

        return view('rentroom.appartamenti.form', compact('appartamento'));
    }

    /**
     * Salva le modifiche ad un appartamento
     */
    public function update(AppartamentoRequest $request, Appartamento $appartamento): RedirectResponse
    {
        Gate::authorize('update', $appartamento);

        $appartamento->update($request->validated());

        return redirect()
            ->route('rentroom.appartamenti.index', $appartamento)
            ->with('messaggio', 'Modifiche salvate.');
    }

    /**
     * Elimina un appartamento. Per le chiavi esterne del database spariscono anche le sue
     * stanze ed i suoi annunci. La vista chiede conferma prima di inviare la richiesta.
     */
    public function destroy(Appartamento $appartamento): RedirectResponse
    {
        Gate::authorize('delete', $appartamento);

        $appartamento->delete();

        return redirect()
            ->route('rentroom.appartamenti.index')
            ->with('messaggio', 'Appartamento eliminato.');
    }
}
