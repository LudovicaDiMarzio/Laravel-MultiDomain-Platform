<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\AppartamentoRequest;
use App\Models\RentRoom\Appartamento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Gestione del CRUD degli appartamenti e delle relative stanze per i proprietari.
 * Le rotte sono nel gruppo "auth:rentroom + verified". Chi può modificare o eliminare un
 * appartamento lo decide AppartamentoPolicy (Gate::authorize risponde errore 403 se non è permesso).
 */
class AppartamentoController extends Controller
{
    /**
     * Elenco "I miei appartamenti", con il numero di stanze e di posti letto di ciascuno.
     * 
     * @param Request $request
     * @return View
     */
    public function index(Request $request): View
    {
        Gate::authorize('create', Appartamento::class);

        $appartamenti = $request->user('rentroom')->appartamenti()
            ->withCount('stanze')
            ->withSum('stanze as posti_letto_totali', 'posti_letto')
            ->latest()
            ->get();

        return view('rentroom.appartamenti.index', compact('appartamenti'));
    }

    /**
     * Mostra il form per inserire un nuovo appartamento con le sue stanze.
     * 
     * @return View
     */
    public function create(): View
    {
        Gate::authorize('create', Appartamento::class);

        // Appartamento non salvato: la vista del form ne usa i valori come predefiniti.
        $appartamento = new Appartamento(['citta' => "L'Aquila", 'numero_bagni' => 1]);

        return view('rentroom.appartamenti.form', compact('appartamento'));
    }

    /**
     * Salva un appartamento nuovo e crea le relative stanze in un'unica transazione sul db rentroom.
     * 
     * @param AppartamentoRequest $request
     * @return RedirectResponse
     */
    public function store(AppartamentoRequest $request): RedirectResponse
    {
        Gate::authorize('create', Appartamento::class);

        $dati = $request->validated();

        // Apertura della transazione sul DB: apre una connessione SQL (START TRANSACTION)
        // sulla connessione rentroom.
        // La clausola use ($request, $dati) serve in PHP per rendere visibili dentro la
        // funzione anonima le variabili definite fuori da essa.
        DB::connection('rentroom')->transaction(function () use ($request, $dati) {
            // Crea l'appartamento impostando proprietario_id tramite la relazione. Legge
            // l'array $fillable del Model Appartamento, prende solo i campi ammessi ed ignora
            // automaticamente la chiave 'stanze' in $dati, evitando errori SQL per colonna inesistente.
            $appartamento = $request->user('rentroom')->appartamenti()->create($dati);

            // Crea tutte le stanze definite nel form. Cicla sull'array $dati ed esegue una 
            // INSERT INTO stanze per ogni elemento, impostando automaticamente appartamento_id con 
            // l'ID appena generato dal db per $appartamento.
            // Se una di questa INSERT fallisce, la transazione esegue un ROLLBACK, annullando
            // anche l'inserimento dell'appartamento.
            $appartamento->stanze()->createMany($dati['stanze']);
        });

        return redirect()
            ->route('rentroom.appartamenti.index')
            ->with('messaggio', 'Appartamento creato con successo.');
    }

    /**
     * Mostra il form per modificare un appartamento caricando le stanze esistenti.
     * Nota: {appartamento} nell'indirizzo viene trasformato da Laravel nel Model (route model binding).
     * 
     * @param Appartamento $appartamento
     * @return View
     */
    public function edit(Appartamento $appartamento): View
    {
        Gate::authorize('update', $appartamento);

        $appartamento->load('stanze');

        return view('rentroom.appartamenti.form', compact('appartamento'));
    }

    /**
     * Aggiorna i dati dell'appartamento e sincronizza le stanze (aggiorna le esistenti,
     * crea le nuove, elimina quelle rimosse dal form).
     * 
     * @param AppartamentoRequest $request
     * @param Appartamento $appartamento
     * @return RedirectResponse
     */
    public function update(AppartamentoRequest $request, Appartamento $appartamento): RedirectResponse
    {
        Gate::authorize('update', $appartamento);

        $dati = $request->validated();

        DB::connection('rentroom')->transaction(function () use ($appartamento, $dati) {
            $appartamento->update($dati);

            // collect() trasforma l'array PHP $dati['stanze'] in un oggetto 
            // Illuminate\Support\Collection, che mette a disposizione metodi concatenabili
            // per manipolare insiemi di dati senza scrivere cicli foreach annidati.
            $stanzeInviate = collect($dati['stanze']);
            //pluck('id') estrae solo il valore della chiave 'id' da ciascuna stanza inviata dal form (es. ["5", "8", null],
            // dove null corrisponde ad una nuova riga aggiunta con "+ Aggiungi stanza").
            //filter() senza argomenti scarta tutti i valori vuoti (null, "", 0)
            $idMantenuti = $stanzeInviate->pluck('id')->filter()->map(fn ($id) => (int) $id)->all(); //all() riconverte la Collection in un array PHP

            // Elimina solo le stanze appartenenti a questo appartamento rimosse dal form
            $appartamento->stanze()->whereNotIn('id', $idMantenuti)->delete();

            // Distinzione tra modifica e creazione
            foreach ($stanzeInviate as $datiStanza) {
                if (! empty($datiStanza['id'])) {
                    // Il vincolo $appartamento->stanze()->where('id', ...) impedisce
                    // di alterare stanze appartenenti ad altri appartamenti
                    $appartamento->stanze()
                        ->where('id', (int) $datiStanza['id'])
                        ->update([
                            'nome' => $datiStanza['nome'],
                            'posti_letto' => $datiStanza['posti_letto'],
                            'superficie' => $datiStanza['superficie'] ?? null,
                        ]);
                } else {
                    $appartamento->stanze()->create([
                        'nome' => $datiStanza['nome'],
                        'posti_letto' => $datiStanza['posti_letto'],
                        'superficie' => $datiStanza['superficie'] ?? null,
                    ]);
                }
            }
        });

        return redirect()
            ->route('rentroom.appartamenti.index')
            ->with('messaggio', 'Modifiche salvate.');
    }

    /**
     * Elimina un appartamento e a cascata le relative stanze ed annunci.
     * La vista chiede conferma prima di inviare la richiesta.
     * 
     * @param Appartamento $appartamento
     * @return RedirectResponse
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
