<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\AnnuncioStudenteRequest;
use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\StatoAnnuncio;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Models\RentRoom\PoloUniversitario;
use App\Models\RentRoom\Utente;
use App\Services\RentRoom\PubblicazioneAnnunci;
use App\Services\RentRoom\RegolaViolata;
use App\View\RentRoom\ScelteAlloggio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/**
 * Pubblicazione degli annunci da parte degli studenti. Il tipo arriva dalla rotta ({tipo}):
 * - cercasi (ricerca_alloggio): si pubblica subito, senza appartamento e senza bisogno di approvazione;
 * - coinquilino (ricerca_coinquilino) e subentro (subentro): collegati ad un appartamento tramite il 
 *   codice corrispondente, nascono 'in approvazione' e li pubblica il proprietario approvandoli.
 * 
 * I form sono "guidati": invece di far compilare tutto e dare un errore alla fine, ScelteAlloggio calcola
 * prima cosa lo studente può fare ed il form disabilita le scelte che non si possono più fare, spiegando il perché. 
 * Il controller si limita a HTTP; regole di business le applica PubblicazioneAnnunci.
 */
class AnnuncioStudenteController extends Controller implements HasMiddleware
{
    /**
     * Permessi verificati prima dei metodi e prima della validazione:
     * 
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:creaAnnuncioStudente,' . Annuncio::class)
        ];
    }

    /**
     * Mostra il form del tipo richiesto. Se lo studente non può pubblicare (ha già un cercasi 
     * o un subentro aperto), la pagina lo dice, con il link all'annuncio, al posto del form. 
     * La rotta ha un limite di richieste al minuto, per evitare che si provi ad indovinare il codice.
     * 
     * @param Request $request
     * @param string $tipo cercasi, coinquilino o subentro
     * @param ScelteAlloggio $scelte
     * @return View|RedirectResponse
     */
    public function create(Request $request, string $tipo, ScelteAlloggio $scelte,): View|RedirectResponse {
        $tipoAnnuncio = $this->tipoAnnuncio($tipo);
        $utente = $request->user('rentroom');

        // Limite che vale a prescindere dall'appartamento: un solo cercasi, un solo subentro aperti, tipi incompatibili.
        $blocco = $scelte->bloccoGenerale($utente, $tipoAnnuncio);

        if ($tipoAnnuncio === TipoAnnuncio::RicercaAlloggio) {
            return view ('rentroom.annunci.ricerca', [
                'blocco' => $blocco,
                'poli' => PoloUniversitario::orderBy('nome')->get(),
            ]);
        }

        return $this->formConAlloggio($request, $tipoAnnuncio, $utente, $blocco, $scelte);
    }

    /**
     * Form di coinquilino e subentro, in due passi nella stessa rotta: senza ?codice= chiede solo il
     * codice dell'appartamento; con un codice valido mostra il resto del form, che per quell'appartamento
     * elenca cosa si può offrire. I dati dell'appartamento compaiono solo nel form (città, zona e
     * stanze): l'indirizzo preciso non viene mai mostrato a chi conosce il codice.
     *
     * @param  Request  $request
     * @param  TipoAnnuncio  $tipoAnnuncio
     * @param  Utente  $utente
     * @param  array|null  $blocco  limite generale già calcolato (se c'è, non si mostra il form)
     * @param  ScelteAlloggio $scelte
     * @return View|RedirectResponse
     */
    private function formConAlloggio(
        Request $request,
        TipoAnnuncio $tipoAnnuncio,
        Utente $utente,
        ?array $blocco,
        ScelteAlloggio $scelte,
    ): View|RedirectResponse {
        // Passo 1: c'è un limite generale oppure manca ancora il codice.
        if ($blocco !== null || ! $request->filled('codice')) {
            return view('rentroom.annunci.con-alloggio', [
                'tipoAnnuncio' => $tipoAnnuncio,
                'blocco' => $blocco,
                'appartamento' => null,
            ]);
        }

        // Passo 2: il codice deve esistere e non deve contraddire gli altri annunci dello studente.
        $appartamento = Appartamento::daCodice($request->query('codice'));

        $errore = $appartamento === null
            ? 'Codice appartamento non valido: controlla di averlo scritto bene.'
            : ($scelte->bloccoGenerale($utente, $tipoAnnuncio, $appartamento)['messaggio'] ?? null);

        if ($errore !== null) {
            return redirect()
                ->route('rentroom.annunci.studente.create', $tipoAnnuncio->slug())
                ->withErrors(['codice' => $errore])
                ->withInput();
        }

        $appartamento->load('stanze');

        return view('rentroom.annunci.con-alloggio', [
            'tipoAnnuncio' => $tipoAnnuncio,
            'blocco' => null,
            'appartamento' => $appartamento,
        ] + $scelte->perStudente($utente, $tipoAnnuncio, $appartamento));
    }

    /**
     * Salva l'annuncio. L'autore, il tipo, lo stato, la scadenza e l'appartamento li imposta il
     * sistema, non il form: lo stato dipende dal tipo e l'appartamento si ricava dal codice.
     * 
     * Se una regola di business non è rispettata (limiti dello studente, coerenza dei dati) si
     * torna al form con il motivo nel riquadro in alto.
     * 
     * @param AnnuncioStudenteRequest $request
     * @param PubblicazioneAnnunci $pubblicazione
     * @return RedirectResponse
     */
    public function store(AnnuncioStudenteRequest $request, PubblicazioneAnnunci $pubblicazione): RedirectResponse 
    {
        $tipoAnnuncio = $request->tipoAnnuncio();

        // Il codice serve solo a trovare l'appartamento: non è una colonna di annunci
        $dati = Arr::except($request->validated(), ['codice']);

        if ($tipoAnnuncio !== TipoAnnuncio::RicercaAlloggio) {
            $dati['appartamento_id'] = $request->appartamento()->id; // null solo per il cercasi
        }

        try {
            $annuncio = $pubblicazione->pubblica($request->user('rentroom'), $tipoAnnuncio, $dati);
        } catch (RegolaViolata $e) {
            return back()->withInput()->withErrors(['annuncio' => $e->violazione->messaggioConInvito()]);
        }

        if ($annuncio->stato === StatoAnnuncio::Attivo) {
            $messaggio = 'Annuncio pubblicato con successo nella bacheca cercasi: resterà visibile fino al '
                . $annuncio->scade_il->format('d/m/Y') . '.';
        } else {
            $messaggio = 'Annuncio inviato con successo: sarà pubblicato appena il proprietario dell\'appartamento l\'avrà approvato.';

            // Avviso non bloccante: se sullo stesso alloggio c'è già un annuncio attivo, il proprietario
            // dovrà chiuderlo prima di approvare. Il form guidato lo aveva già segnalato.
            if ($pubblicazione->ostacoli($annuncio) !== null) {
                $messaggio .= ' Nota: sullo stesso alloggio c\'è già un annuncio attivo, che il proprietario dovrà chiudere prima di poter approvare il tuo.';
            }
        }

        return redirect()
            ->route('rentroom.annunci.miei')
            ->with('messaggio', $messaggio)
            ->with('evidenzia', $annuncio->id);
    }

    /**
     * Converte il parametro di rotta nel tipo di annuncio; un valore sconosciuto dà errore 404.
     * 
     * @param string $slug
     * @return TipoAnnuncio
     */
    private function tipoAnnuncio(string $slug): TipoAnnuncio
    {
        return TipoAnnuncio::daSlug($slug) ?? abort(404);
    }
}
