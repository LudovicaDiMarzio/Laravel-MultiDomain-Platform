<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ricorda da quale pagina di RentRoom si è arrivati a un form di pubblicazione, per il pulsante «Annulla».
 *
 * Il form non può usare url()->previous(): dopo un errore (codice sbagliato, regola violata) la pagina si
 * ricarica e la pagina "precedente" diventa il form stesso, quindi «Annulla» restava sullo stesso form in
 * un ciclo. Qui la provenienza si salva in sessione solo quando si arriva da una pagina che non è un form di
 * pubblicazione: le ricariche dello stesso form (e il passaggio da un form all'altro) la lasciano com'è. Si usa solo sulle rotte GET dei form, senza JavaScript.
 *
 * Si salva solo un indirizzo di RentRoom dello stesso sito (preso dall'intestazione Referer, che il
 * browser controlla): così «Annulla» non può portare altrove.
 */
class RicordaProvenienzaForm
{
    /**
     * Chiave della sessione in cui si salva la provenienza.
     */
    private const CHIAVE = 'rentroom.provenienza_form';

    /**
     * Inizio del percorso dei form di pubblicazione (offerta, cercasi, coinquilino, subentro).
     */
    private const PERCORSO_FORM = 'rentroom/annunci/nuovo';

    /**
     * Salva la pagina di provenienza, se è una pagina di RentRoom che non è uno dei form di pubblicazione.
     *
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $provenienza = $request->headers->get('referer');

        if ($provenienza !== null && $this->eUnaPaginaDelModulo($request, $provenienza) && ! str_starts_with($this->percorso($provenienza), self::PERCORSO_FORM)) {
            $request->session()->put(self::CHIAVE, $provenienza);
        }

        return $next($request);
    }

    /**
     * L'indirizzo a cui porta «Annulla»: la pagina da cui si è arrivati al form, o la home di RentRoom se
     * non c'è (indirizzo digitato a mano, sessione nuova).
     *
     * @return string
     */
    public static function destinazione(): string
    {
        return session(self::CHIAVE) ?? route('rentroom.home');
    }

    /**
     * Indica se l'indirizzo è una pagina di RentRoom dello stesso sito della richiesta.
     *
     * @param  Request  $request
     * @param  string  $indirizzo
     * @return bool
     */
    private function eUnaPaginaDelModulo(Request $request, string $indirizzo): bool
    {
        return parse_url($indirizzo, PHP_URL_HOST) === $request->getHost()
            && str_starts_with($this->percorso($indirizzo), 'rentroom');
    }

    /**
     * Il percorso di un indirizzo, senza barra iniziale e senza parametri (come Request::path()).
     *
     * @param  string  $indirizzo
     * @return string
     */
    private function percorso(string $indirizzo): string
    {
        return trim((string) parse_url($indirizzo, PHP_URL_PATH), '/');
    }
}
