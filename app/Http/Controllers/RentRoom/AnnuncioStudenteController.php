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
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Pubblicazione degli annunci da parte degli studenti. Il tipo arriva dalla rotta ({tipo}):
 * - cercasi (ricerca_alloggio): si pubblica subito, senza appartamento e senza bisogno di approvazione;
 * - coinquilino (ricerca_coinquilino) e subentro (subentro): collegati ad un appartamento tramite il 
 *   codice corrispondente, nascono 'in approvazione' e li pubblica il proprietario approvandoli.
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
     * Mostra il form del tipo richiesto.
     * Per coinquilino e subentro il form ha due passi nella stessa rotta: senza codice chiede
     * solo il codice dell'appartamento; con un codice valido mostra il resto del form. 
     * La rotta ha un limite di richieste al minuto, per evitare che si provi ad indovinare il codice.
     * 
     * @param Request $request
     * @param string $tipo cercasi, coinquilino o subentro
     * @return View|RedirectResponse
     */
    public function create(Request $request, string $tipo): View|RedirectResponse
    {
        $tipoAnnuncio = $this->tipoAnnuncio($tipo);

        if ($tipoAnnuncio === TipoAnnuncio::RicercaAlloggio) {
            return view ('rentroom.annunci.ricerca', [
                'poli' => PoloUniversitario::orderBy('nome')->get(),
            ]);
        }

        // Passo 1: ancora nessun codice, il form chiede solo quello.
        $appartamento = null;

        // Passo 2: se il codice c'è, si cerca l'appartamento. I suoi dati compaiono solo nel form
        // (città, zona e stanze): l'indirizzo preciso non viene mai mostrato a chi conosce il codice.
        if ($request->filled('codice')) {
            $appartamento = Appartamento::daCodice($request->query('codice'));

            if ($appartamento === null) {
                return redirect()
                    ->route('rentroom.annunci.studente.create', $tipo)
                    ->withErrors(['codice' => 'Codice appartamento non valido: controlla di averlo scritto bene.'])
                    ->withInput();
            }

            $appartamento->load('stanze');
        }

        return view('rentroom.annunci.con-alloggio', compact('tipoAnnuncio', 'appartamento'));
    }

    /**
     * Salva l'annuncio. L'autore, il tipo, lo stato, la scadenza e l'appartamento li imposta il
     * sistema, non il form: lo stato dipende dal tipo e l'appartamento si ricava dal codice.
     * 
     * I limiti agli annunci già aperti dello studento di controllano qui, dentro una transazione
     * che blocca la riga dell'autore: un doppio clic su "Invia" produce due richieste simultanee
     * e senza blocco entrambe vedrebbero "nessun annuncio aperto" e passerebbero.
     * 
     * @param AnnuncioStudenteRequest $request
     * @param string $tipo cercasi, coinquilino o subentro
     * @param LimitiAnnuncioAutore $limiti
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

            // Avviso non bloccante: se sullo stesso alloggio c'è già un annuncio attivo (di solito l'offerta
            // del proprietario, ormai superata), lo studente non può farci nulla, ma è bene che sappia
            // che l'approvazione richiederà prima la chiusura di quell'annuncio.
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
