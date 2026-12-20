<?php

namespace App\Http\Controllers\RentRoom;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\AnnuncioStudenteRequest;
use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\StatoAnnuncio;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use App\Models\RentRoom\PoloUniversitario;
use App\Models\RentRoom\Stanza;
use App\Models\RentRoom\Utente;
use App\Services\RentRoom\DisponibilitaAlloggio;
use App\Services\RentRoom\LimitiAnnunciAutore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pubblicazione degli annunci da parte degli studenti. Il tipo arriva dalla rotta ({tipo}):
 * - cercasi (ricerca_alloggio): si pubblica subito, senza appartamento e senza bisogno di approvazione;
 * - coinquilino (ricerca_coinquilino) e subentro (subentro): collegati ad un appartamento tramite il 
 *   codice corrispondente, nascono 'in approvazione' e li pubblica il proprietario approvandoli.
 * 
 * I form sono "guidati": invece di far compilare tutto e dare un errore alla fine, il server calcola
 * prima cosa lo studente può fare (limiti sui suoi annunci aperti) e disabilita le scelta
 * che non si possono più fare, spiegando il perché.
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
     * @param LimitiAnnunciAutore $limiti
     * @param DisponibilitaAlloggio $disponibilita
     * @return View|RedirectResponse
     */
    public function create(
        Request $request, 
        string $tipo, 
        LimitiAnnunciAutore $limiti, 
        DisponibilitaAlloggio $disponibilita
    ): View|RedirectResponse {
        $tipoAnnuncio = $this->tipoAnnuncio($tipo);
        $utente = $request->user('rentroom');

        // Limite che vale a prescindere dall'appartamento: un solo cercasi, un solo subentro aperti.
        $blocco = $limiti->bloccoPerForm($utente, $tipoAnnuncio);

        if ($tipoAnnuncio === TipoAnnuncio::RicercaAlloggio) {
            return view ('rentroom.annunci.ricerca', [
                'blocco' => $blocco,
                'poli' => PoloUniversitario::orderBy('nome')->get(),
            ]);
        }

        return $this->formConAlloggio($request, $tipoAnnuncio, $utente, $blocco, $limiti, $disponibilita);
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
     * @param  LimitiAnnunciAutore  $limiti
     * @param  DisponibilitaAlloggio  $disponibilita
     * @return View|RedirectResponse
     */
    private function formConAlloggio(
        Request $request,
        TipoAnnuncio $tipoAnnuncio,
        Utente $utente,
        ?array $blocco,
        LimitiAnnunciAutore $limiti,
        DisponibilitaAlloggio $disponibilita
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

        if ($appartamento === null) {
            $errore = 'Codice appartamento non valido: controlla di averlo scritto bene.';
        } else {
            $errore = $limiti->bloccoPerForm($utente, $tipoAnnuncio, $appartamento)['messaggio'] ?? null;
        }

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
        ] + $this->scelteAlloggio(
            $appartamento,
            $limiti->opzioniStanze($utente, $appartamento),
            $disponibilita->opzioni($appartamento)['stanze']
        ));
    }

    /**
     * Prepara le voci del menu "Cosa offri": una per ogni stanza intera e una per ogni posto letto
     * delle stanze condivise. Ogni voce può essere:
     * - bloccata: lo studente ha già un annuncio che lo impedisce, la voce è disabilitata;
     * - con avviso: è selezionabile, ma c'è già un annuncio attivo di altri sullo stesso alloggio. Non
     *   blocca: il proprietario dovrà chiuderlo all'approvazione. Per riservatezza l'avviso non
     *   dice di chi è l'annuncio.
     *
     * @param  Appartamento  $appartamento  con le stanze
     * @param  array<int, array>  $blocchi  limiti dello studente, per stanza (LimitiAnnunciAutore::opzioniStanze)
     * @param  array<int, array>  $avvisi  conflitti con annunci di altri, per stanza (DisponibilitaAlloggio::opzioni)
     * @return array{alloggi: \Illuminate\Support\Collection, bloccate: \Illuminate\Support\Collection, avvertite: \Illuminate\Support\Collection}
     */
    private function scelteAlloggio(Appartamento $appartamento, array $blocchi, array $avvisi): array
    {
        $voci = collect();

        foreach ($appartamento->stanze as $stanza) {
            $descrizione = "{$stanza->nome} - {$stanza->posti_letto} " . ($stanza->posti_letto == 1 ? 'posto letto' : 'posti letto');

            // Una stanza intera si offre sempre; un posto letto solo in una stanza condivisa (almeno 2 posti).
            $tipologie = ['stanza' => 'Stanza intera'];

            if ($stanza->posti_letto >= 2) {
                $tipologie['posto_letto'] = 'Posto letto';
            }

            foreach ($tipologie as $tipologia => $gruppo) {
                $blocco = $blocchi[$stanza->id][$tipologia];

                $voci->push([
                    'gruppo' => $gruppo,
                    'valore' => "{$tipologia}:{$stanza->id}",
                    'etichetta' => $descrizione,
                    'titolo' => "{$stanza->nome} (" . Str::lower($gruppo) . ')',
                    'blocco' => $blocco,
                    // L'avviso ha senso solo se la voce è selezionabile.
                    'avviso' => $blocco === null ? $avvisi[$stanza->id][$tipologia] : null,
                ]);
            }
        }

        // I motivi si mostrano sotto il menu: per ogni voce interessata, il titolo e il conflitto.
        $comeMotivo = fn (string $chiave) => $voci
            ->filter(fn (array $voce) => $voce[$chiave] !== null)
            ->map(fn (array $voce) => ['titolo' => $voce['titolo'], 'conflitto' => $voce[$chiave]])
            ->values();

        return [
            'alloggi' => $voci->groupBy('gruppo'),
            'bloccate' => $comeMotivo('blocco'),
            'avvertite' => $comeMotivo('avviso'),
        ];
    }

    /**
     * Salva l'annuncio. L'autore, il tipo, lo stato, la scadenza e l'appartamento li imposta il
     * sistema, non il form: lo stato dipende dal tipo e l'appartamento si ricava dal codice.
     * 
     * I limiti agli annunci già aperti dello studento si controllano qui, dentro una transazione
     * che blocca la riga dell'autore: un doppio clic su "Invia" produce due richieste simultanee
     * e senza blocco entrambe vedrebbero "nessun annuncio aperto" e passerebbero. Il form guidato
     * li ha già mostrati, ma la situazione può cambiare tra l'apertura della pagina e l'invio.
     * 
     * @param AnnuncioStudenteRequest $request
     * @param string $tipo cercasi, coinquilino o subentro
     * @param LimitiAnnunciAutore $limiti
     * @param DisponibilitaAlloggio $disponibilita
     * @return RedirectResponse
     */
    public function store(
        AnnuncioStudenteRequest $request, 
        string $tipo, //TODO: NON SERVE? DA TOGLIERE QUI O DA TOGLIERE SOTTO?
        LimitiAnnunciAutore $limiti,
        DisponibilitaAlloggio $disponibilita
        ): RedirectResponse {
        $tipoAnnuncio = $request->tipoAnnuncio();
        $utente = $request->user('rentroom');

        // Il codice serve solo a trovare l'appartamento: non è una colonna di annunci
        $dati = Arr::except($request->validated(), ['codice']);

        $appartamento = $request->appartamento(); // null per il cercasi
        $tipologia = TipologiaAlloggio::tryFrom($dati['tipologia'] ?? ''); // null se 'indifferente'
        $stanza = isset($dati['stanza_id']) ? Stanza::find($dati['stanza_id']) : null;

        $annuncio = DB::connection('rentroom')->transaction(
            function () use ($utente, $tipoAnnuncio, $dati, $appartamento, $tipologia, $stanza, $limiti): Annuncio {
                // Blocca la riga dell'autore fino alla fien della transazione: le richieste dello 
                // stesso studente vengono eseguite una dopo l'altra, quindi il controllo vale.
                Utente::whereKey($utente->id)->lockForUpdate()->first();

                $conflitto = $limiti->conflitto($utente, $tipoAnnuncio, $appartamento, $tipologia, $stanza);

                if ($conflitto !== null) {
                    // Annulla la transazione e riporta al form con l'errore nel riquadro in alto.
                    throw ValidationException::withMessages(['annuncio' => $conflitto . ' Chiudi prima l\'annuncio già aperto.']);
                }

                // make() imposta autore_id dalla relazione dell'utente loggato.
                $annuncio = $utente->annunci()->make($dati);
                $annuncio->tipo = $tipoAnnuncio;
                $annuncio->scade_il = today()->addDays(Annuncio::DURATA_GIORNI);

                if ($tipoAnnuncio === TipoAnnuncio::RicercaAlloggio) {
                    // Chi cerca casa non ha bisogno di approvazione: l'annuncio è subito visibile.
                    $annuncio->stato = StatoAnnuncio::Attivo;
                } else {
                    // Coinquilino e subentro riguardano un appartamento che ha un proprietario: finché
                    // non lo approva, l'annuncio non è visibile.
                    $annuncio->appartamento_id = $appartamento->id;
                    $annuncio->stato = StatoAnnuncio::InApprovazione;
                }

                $annuncio->save();

                return $annuncio;
            }
        );

        if ($tipoAnnuncio === TipoAnnuncio::RicercaAlloggio) {
            $messaggio = 'Annuncio pubblicato con successo nella bacheca cercasi: resterà visibile fino al '
                . $annuncio->scade_il->format('d/m/Y') . '.';
        } else {
            $messaggio = 'Annuncio inviato con successo: sarà pubblicato appena il proprietario dell\'appartamento l\'avrà approvato.';

            // Avviso non bloccante: se sullo stesso alloggio c'è già un annuncio attivo, il proprietario
            // dovrà chiuderlo prima di approvare. Il form guidato lo aveva già segnalato.
            if ($disponibilita->conflitto($appartamento, $tipologia, $stanza) !== null) {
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
