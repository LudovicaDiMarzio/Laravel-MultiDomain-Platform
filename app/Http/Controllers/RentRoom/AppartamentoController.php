<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\AppartamentoRequest;
use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Services\RentRoom\RegolaViolata;
use App\Services\RentRoom\RegoleIntegrita;
use App\Services\RentRoom\CodiceViolazione;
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
 * 
 * Modifica ed eliminazione non devono invalidare gli annunci aperti (regole I, in RegoleIntegrita):
 * si verificano dentro la transazione, dopo aver bloccato la riga dell'appartamento. È lo stesso blocco
 * che prende PubblicazioneAnnunci, quindi una modifica ed una pubblicazione simultanee vengono eseguite
 * una dopo l'altra.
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

        // Annunci aperti per appartamento (id => numero), in una sola query: la vista disabilita
        // "Elimina" per quelli che ne hanno (regola I1) e dice quanti sono.
        $apertiPerAppartamento = Annuncio::aperti()
            ->whereIn('appartamento_id', $appartamenti->modelKeys())
            ->selectRaw('appartamento_id', 'count(*) as totale')
            ->groupBy('appartamento_id')
            ->pluck('totale', 'appartamento_id');

        return view('rentroom.appartamenti.index', compact('appartamenti', 'apertiPerAppartamento'));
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
     * @param RegoleIntegrita $integrita
     * @return View
     */
    public function edit(Appartamento $appartamento, RegoleIntegrita $integrita): View
    {
        $appartamento->load('stanze');

        // Stanze con annunci aperti: il form disattiva "Rimuovi" e fissa il minimo dei posti letto.
        $vincoli = $integrita->vincoliDelleStanze($appartamento, $this->apertiDi($appartamento));

        return view('rentroom.appartamenti.form', compact('appartamento', 'vincoli'));
    }

    /**
     * Aggiorna i dati dell'appartamento e sincronizza le sue stanze in transazione, dopo aver verificato con 
     * RegoleIntegrita (I2 e I3) che la nuova composizione non invalidi gli annunci aperti.
     *
     * @param AppartamentoRequest  $request
     * @param Appartamento  $appartamento
     * @param RegoleIntegrita $integrita
     * @return RedirectResponse
     */
    public function update(AppartamentoRequest $request, Appartamento $appartamento, RegoleIntegrita $integrita): RedirectResponse
    {
        $dati = $request->validated();

        try {
            DB::connection('rentroom')->transaction(function () use ($appartamento, $dati, $integrita): void {
                $bloccato = $this->bloccaConStanze($appartamento);

                $violazione = $integrita->perModifica($bloccato, $dati['stanze'], $this->apertiDi($bloccato));

                if ($violazione !== null) {
                    // Lanciando l'eccezione la transizione viene annullata, senza modifiche.
                    throw new RegolaViolata($violazione);
                }

                $bloccato->update($dati);
                $this->sincronizzaStanze($bloccato, $dati['stanze']);
            });
        } catch (RegolaViolata $e) {
            // Se la modifica toglieva una stanza con annunci aperti, il form torna con le stanze salvate:
            // altrimenti quella stanza non comparirebbe più e non ci sarebbe modo di recuperarla.
            $input = $e->violazione->codice === CodiceViolazione::StanzaConAnnunciAperti
                ? $request->except('stanze')
                : $request->all();

            return back()->withInput()->withErrors(['stanze' => $e->violazione->messaggio()]);
        }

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
     * @param RegoleIntegrita $integrita
     * @return RedirectResponse
     */
    public function destroy(Appartamento $appartamento, RegoleIntegrita $integrita): RedirectResponse
    {
        try{
            DB::connection('rentroom')->transaction(function () use ($appartamento, $integrita): void {
                $bloccato = $this->bloccaConStanze($appartamento);

                $violazione = $integrita->perEliminazione($bloccato, $this->apertiDi($bloccato));

                if ($violazione !== null) {
                    throw new RegolaViolata($violazione);
                }

                // Se ci sono solo annunci già chiusi, rifiutati o scaduti (oppure nessuno),
                // l'eliminazione procede e rimuove a cascata stanze e storico annunci.
                $bloccato->delete();
            });
        } catch (RegolaViolata $e) {
            return back()->with('errore', $e->violazione->messaggio());
        }

        return redirect()
            ->route('rentroom.appartamento.index')
            ->with('messaggio', 'Appartamento eliminato.');
    }

    /**
     * Blocca la riga dell'appartamento fino alla fine della transazione e la restituisce con le stanze
     * salvate, rilette dal database. L'appartamento arriva dalla rotta, letto prima della transazione: con 
     * il blocco si lavora sui dati correnti e nessun altro può pubblicare o modificare nel frattempo.
     * 
     * @param Appartamento $appartamento
     * @return Appartamento
     */
    public function bloccaConStanze(Appartamento $appartamento): Appartamento
    {
        return Appartamento::whereKey($appartamento->getKey())->lockForUpdate()->with('stanze')->firstOrFail();
    }

    /**
     * Gli annunci aperti (attivi o in approvazione, non scaduti) di un appartamento, per le regole I.
     * 
     * @param Appartamento $appartamento
     * @return \Illuminate\Database\Eloquent\Collection<int, Annuncio>
     */
    private function apertiDi(Appartamento $appartamento)
    {
        return Annuncio::aperti()->diAppartamento($appartamento)->get();
    }
}
