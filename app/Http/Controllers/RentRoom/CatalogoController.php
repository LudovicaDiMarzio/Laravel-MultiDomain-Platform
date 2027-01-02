<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\CatalogoRequest;
use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\PoloUniversitario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Catalogo degli alloggi: gli annunci attivi che offrono un alloggio (offerte, coinquilini, subentri),
 * con ricerca, filtri e ordinamento e la pagina di dettaglio di un singolo annuncio. Non applica regole di 
 * business: compone la query con gli scope di Annuncio in base ai filtri validati da CatalogoRequest e 
 * lascia i permessi alla policy.
 */
class CatalogoController extends Controller
{
    /**
     * Annunci per pagina. Multiplo di 2, 3 e 4: la griglia di card non lascia righe incomplete.
     */
    private const PER_PAGINA = 12;

    /**
     * Testi dei criteri di ordinamento (le chiavi sono quelle di Annuncio::ORDINAMENTI).
     */
    private const ETICHETTE_ORDINE = [
        'recenti' => 'Più recenti',
        'prezzo_asc' => 'Prezzo crescente',
        'prezzo_desc' => 'Prezzo decrescente',
        'vicinanza' => 'Più vicini al polo',
    ];

    /**
     * Mostra il catalogo.
     * Il permesso si controlla con Gate::forUser(): la rotta è pubblica, quindi non passa dal middleware
     * "auth:rentroom" e Laravel non saprebbe quale guard usare per cercare l'utente.
     *
     * @param CatalogoRequest $request
     * @return View|RedirectResponse
     */
    public function index(CatalogoRequest $request): View|RedirectResponse
    {
        $utente = Auth::guard('rentroom')->user(); // null per un ospite

        // TODO: approfondisci Gate::forUser
        if (Gate::forUser($utente)->denies('vedeCatalogo', Annuncio::class)) {
            // Solo i proprietari arrivano qui: il loro "catalogo" è la bacheca delle richieste.
            return redirect()->route('rentroom.richieste.index');
        }

        $filtri = $request->validated();

        // I poli servono alla barra di ricerca, al filtro "vicino a" e alla distanza sulle card.
        $poli = PoloUniversitario::orderBy('nome')->get();
        $polo = isset($filtri['polo']) ? $poli->firstWhere('id', (int) $filtri['polo']) : null;

        // Con un polo scelto si parte dai più vicini; "vicinanza" senza polo non ha senso e vale "recenti".
        $ordine = $filtri['sort'] ?? ($polo ? 'vicinanza' : 'recenti');
        if ($ordine === 'vicinanza' && $polo === null) {
            $ordine = 'recenti';
        }

        // Il menu "Prezzo" della home, con "Tutti", invia un valore vuoto: si scartano i vuoti, così
        // le viste ricevono solo le fasce davvero scelte.
        $filtri['fasce'] = array_values(array_filter($filtri['fasce'] ?? []));

        $annunci = Annuncio::attivi()->conAlloggio()
            ->with('appartamento.stanze')
            ->when($filtri['tipi'] ?? [], fn ($query, $tipi) => $query->whereIn('tipo', $tipi))
            ->when($filtri['tipologia'] ?? null, fn ($query, $tipologia) => $query->where('tipologia', $tipologia))
            ->when($request->boolean('spese_incluse'), fn ($query) => $query->where('spese_incluse', true))
            ->when($filtri['disponibilita'] ?? null, fn ($query, $chiave) => $query->disponibileEntro(Annuncio::DISPONIBILITA_FILTRI[$chiave]))
            ->when($polo, fn ($query, $polo) => $query->vicinoAPolo($polo))
            ->nelLuogo($filtri['dove'] ?? null)
            ->nelPrezzo($filtri['fasce'])
            ->ordinaPer($ordine, $polo)
            ->paginate(self::PER_PAGINA)
            ->withQueryString(); // i link delle pagine mantengono i filtri

        return view('rentroom.annunci.index', [
            'annunci' => $annunci,
            'poli' => $poli,
            'polo' => $polo,
            'filtri' => $filtri,
            'zone' => Appartamento::zoneNelCatalogo(), // suggerimenti del campo "Dove"
            'ordine' => $ordine,
            'etichetteOrdine' => self::ETICHETTE_ORDINE,
            // Voce disattivata (non nascosta): si spiega all'utente come attivarla.
            'ordiniNonDisponibili' => $polo ? [] : [
                'vicinanza' => 'Scegli un polo universitario nella barra di ricerca per ordinare gli annunci per vicinanza.',
            ],
        ]);
    }

    /**
     * Mostra il dettaglio di un annuncio con alloggio (offerta, ricerca coinquilino, subentro).
     * Come index(), la rotta è pubblica: l'utente si cerca sul guard del modulo ed il permesso si controlla con 
     * Gate::forUser(). Se authorize() non concede, l'eccezione diventa una pagina 404 (vedi AnnuncioPolicy::vedi()).
     * 
     * Agli ospiti la vista non mostra indirizzo e mappa: per loro non si passano nemmeno, altrimenti le coordinate
     * resterebbero leggibili nel sorgente della pagina anche con il riquadro nascosto.
     * 
     * @param Annuncio $annuncio caricato da Laravel dall'id nell'indirizzo (route model binding)
     * @return View
     */
    // TODO: DA APPROFONDIRE QUESTO METODO
    public function show(Annuncio $annuncio): View
    {
        $utente = Auth::guard('rentroom')->user(); // null per un ospite

        Gate::forUser($utente)->authorize('vedi', $annuncio);

        // Tutto quello che serve alla pagina, in poche query: autore, appartamento e le sue stanze (in ordine fisso).
        $annuncio->load(['autore', 'appartamento.stanze' => fn ($stanze) => $stanze->orderBy('id')]);

        // "Torna agli annunci": se si arriva dal catalogo si torna alla stessa pagina con gli stessi filtri (l'indirizzo
        // precedente li contiene), altrimenti (home, link diretto, altra pagina) al catalogo senza filtri.
        // Si confronta il perscorso e non l'inizio dell'indirizzo: "annunci/7" comincia come "annunci" ma è un dettaglio.
        $catalogo = route('rentroom.annunci.index');
        $precedente = url()->previous($catalogo);
        $tornaA = parse_url($precedente, PHP_URL_PATH) === parse_url($catalogo, PHP_URL_PATH) ? $precedente : $catalogo;

        return view('rentroom.annunci.show', [
            'annuncio' => $annuncio,
            'utente' => $utente,
            'vicinanza' => $annuncio->appartamento->poloVicino(PoloUniversitario::orderBy('nome')->get()),
            'tornaA' => $tornaA,
        ]);
    }
}
