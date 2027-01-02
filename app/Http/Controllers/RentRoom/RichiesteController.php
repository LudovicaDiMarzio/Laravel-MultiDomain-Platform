<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\RichiesteRequest;
use App\Models\RentRoom\Annuncio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

/**
 * Bacheca delle richieste degli studenti: gli annunci "cercasi alloggio" attivi, visibili a studenti e 
 * proprietari. Non applica regole di business: compone la query con gli scope di Annuncio in base ai 
 * filtri validati da RichiesteRequest.
 */
class RichiesteController extends Controller implements HasMiddleware
{
    /**
     * Richieste per pagina.
     */
    private const PER_PAGINA = 10;

    /**
     * Testi dei criteri di ordinamento (le chiavi sono quelli di Annuncio::ORDINAMENTI_RICHIESTE)
     */
    private const ETICHETTE_ORDINE = [
        'recenti' => 'Più recenti',
        'disponibilita' => 'Disponibilità più vicina',
    ];

    /**
     * Permesso verificato prima del metodo: AnnuncioPolicy::vedeRicheste() (studenti e proprietari).
     * Gli ospiti non arrivano qui: la rotta è nel gruppo "auth:rentroom". 
     * 
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:vedeRichieste,' . Annuncio::class, only: ['index']),
        ];
    }

    /**
     * Mostra la bacheca.
     * 
     * Con ?evidenzia=ID (il link "Visualizza nella bacheca" della home), la richiesta indicata viene
     * evidenziata ed aperta. Se non si trova nella prima pagina, si reindirizza alla pagina giusta: serve
     * il numero di pagina perché l'indirizzo con l'ancora (#richiesta-ID) punti ad una riga che esiste.
     * 
     * @param RichiesteRequest $request
     * @return View|RedirectResponse
     */
    public function index(RichiesteRequest $request): View|RedirectResponse
    {
        $filtri = $request->validated();
        $tipologie = $filtri['tipologie'] ?? [];
        $ordine = $filtri['sort'] ?? 'recenti';

        // L'evidenziazione vale solo per l'elenco "semplice" (senza filtri nè ordinamento scelti), come 
        // quello a cui porta la home: con filtri la richiesta potrebbe non esserci ed il calcolo della
        // pagina sarebbe diverso.
        $evidenziata = null;
        if (isset($filtri['evidenzia']) && $tipologie === [] && ! isset($filtri['sort'])) {
            // Se la richiesta è chiusa, scaduta o inesistente $evidenzia resta null e l'elenco è quello normale.
            $evidenziata = Annuncio::attivi()->ricerche()->find($filtri['evidenzia']);
        }

        if ($evidenziata && ! $request->has('page')) {
            // Quante richieste vengono prima di questa, divise per quelle di una pagina: la sua pagina.
            $pagina = intdiv(Annuncio::attivi()->ricerche()->piuRecentiDi($evidenziata)->count(), self::PER_PAGINA) +1;

            if ($pagina > 1) {
                return redirect()->to(
                    route('rentroom.richieste.index', ['evidenzia' => $evidenziata->id, 'page' => $pagina])
                    . '#richiesta-' . $evidenziata->id // '#richiesta-' serve al browser per scorrere fino a quella riga
                );
            }
        }

        $richieste = Annuncio::attivi()->ricerche()
            ->with(['autore', 'poloPreferito'])
            ->nelleTipologie($tipologie)
            ->ordinaRichiestePer($ordine)
            ->paginate(self::PER_PAGINA)
            ->withQueryString(); // i link delle pagine mantengono i filtri

        return view('rentroom.richieste.index', [
            'richieste' => $richieste,
            'filtri' => ['tipologie' => $tipologie, 'sort' => $filtri['sort'] ?? null],
            'ordine' => $ordine,
            'etichetteOrdine' => self::ETICHETTE_ORDINE,
            'evidenziataId' => $evidenziata?->id,
        ]);
    }
}