<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\AppartamentoRequest;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\StatoAnnuncio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

/**
 * Gestione del CRUD degli appartamenti e delle relative stanze per i proprietari.
 * Le rotte sono nel gruppo "auth:rentroom + verified". I permessi sono verificati
 * prima dell'esecuzione dei metodi (e prima della validazione) tramite AppartamentoPolicy.
 */
class AppartamentoController extends Controller implements HasMiddleware
{
    /**
     * Registra i middleware di autorizzazione sul controller.
     * Il parametro 'appartamento' corrisponde a quello configurato con ->parameters() in routes/rentroom.php.
     * 
     * @return array<int, Middleware>
     */
    public static function middleware(): array 
    {
        return [
            new Middleware('can:viewAny,' . Appartamento::class, only: ['index']),
            new Middleware('can:create,' . Appartamento::class, only: ['create', 'store']),
            new Middleware('can:update,appartamento', only: ['edit', 'update']),
            new Middleware('can:delete,appartamento', only: ['destroy']),
        ];
    }

    /**
     * Elenco "I miei appartamenti", con il numero di stanze e di posti letto di ciascuno.
     * 
     * @param Request $request
     * @return View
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
     * Mostra il form per inserire un nuovo appartamento con le sue stanze.
     * 
     * @return View
     */
    public function create(): View
    {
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
        $appartamento->load('stanze');

        return view('rentroom.appartamenti.form', compact('appartamento'));
    }

    /**
     * Aggiorna i dati dell'appartamento e sincronizza le sue stanze in transazione.
     * I controlli di compatibilità con gli annunci aperti sono già stati eseguiti da AppartamentoRequest.
     *
     * @param  AppartamentoRequest  $request
     * @param  Appartamento  $appartamento
     * @return RedirectResponse
     */
    public function update(AppartamentoRequest $request, Appartamento $appartamento): RedirectResponse
    {
        $dati = $request->validated();

        DB::connection('rentroom')->transaction(function () use ($appartamento, $dati): void {
            $appartamento->update($dati);
            $this->sincronizzaStanze($appartamento, $dati['stanze']);
        });

        return redirect()
            ->route('rentroom.appartamenti.index')
            ->with('messaggio', 'Modifiche salvate.');
    }

    /**
     * Allinea le stanze dell'appartamento con quelle inviate dal form:
     * elimina quelle rimosse, aggiorna le esistenti e crea le nuove.
     *
     * @param  Appartamento  $appartamento
     * @param  array<int, array<string, mixed>>  $stanzeInviate
     * @return void
     */
    // TODO: c'è un modo più efficiente?
    private function sincronizzaStanze(Appartamento $appartamento, array $stanzeInviate): void
    {
        $idMantenuti = collect($stanzeInviate)
            ->pluck('id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        // Rimuove solo le stanze di questo appartamento non più presenti nel form.
        $appartamento->stanze()->whereNotIn('id', $idMantenuti)->delete();

        foreach ($stanzeInviate as $datiStanza) {
            $attributi = [
                'nome' => $datiStanza['nome'],
                'posti_letto' => $datiStanza['posti_letto'],
                'superficie' => $datiStanza['superficie'] ?? null,
            ];

            if (! empty($datiStanza['id'])) {
                // Il vincolo $appartamento->stanze()->where('id', ...) impedisce
                // di modificare stanze appartenenti ad altri appartamenti.
                $appartamento->stanze()
                    ->where('id', (int) $datiStanza['id'])
                    ->update($attributi);
            } else {
                $appartamento->stanze()->create($attributi);
            }
        }
    }

    /**
     * Elimina un appartamento e a cascata le relative stanze ed annunci già chiusi/scaduti.
     * Blocca l'eliminazione se sono ancora presenti annunci attivi o in approvazione.
     * La vista chiede conferma prima di inviare la richiesta.
     * 
     * @param Appartamento $appartamento
     * @return RedirectResponse
     */
    public function destroy(Appartamento $appartamento): RedirectResponse
    {
        // Verifica se sull'appartamento (o su una qualsiasi delle sue stanze) esistono
        // annunci ancora attivi o in attesa di approvazione da parte del proprietario.
        $haAnnunciAperti = $appartamento->annunci()
            ->whereIn('stato', [StatoAnnuncio::Attivo, StatoAnnuncio::InApprovazione])
            ->exists();

        if ($haAnnunciAperti) {
            return back()->with(
                'errore',
                'Non puoi eliminare un appartamento con annunci attivi o in approvazione: chiudili prima.'
            );
        }

        // Se ci sono solo annunci già chiusi, rifiutati o scaduti (oopure nessuno),
        // l'eliminazione procede e rimuove a cascata stanze e storico annunci.
        $appartamento->delete();

        return redirect()
            ->route('rentroom.appartamenti.index')
            ->with('messaggio', 'Appartamento eliminato.');
    }
}
