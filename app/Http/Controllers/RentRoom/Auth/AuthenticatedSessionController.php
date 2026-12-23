<?php

namespace App\Http\Controllers\RentRoom\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Gestisce l'accesso e l'uscita degli utenti di RentRoom.
 * 
 * Adattato dai controller Breeze di StudyRoom: usa solo il guard 'rentroom'.
 */
class AuthenticatedSessionController extends Controller
{
    /**
     * Mostra il form di login.
     */
    public function create(): View
    {
        return view('rentroom.auth.login');
    }

    /**
     * Gestisce l'invio del form di login.
     * Validazione e tentativo di autenticazione sono in LoginRequest.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // Con credenziali errate lancia una ValidationException: Laravel torna al
        // form con l'errore ed il metodo si interrompe, senza arrivare al redirect.
        $request->authenticate();

        // Nuovo ID di sessione dopo il login, contro il "session fixation".
        // I dati della sessione restano (compreso un eventuale login a StudyRoom).
        $request->session()->regenerate();

        // intended(): riporta l'utente alla pagina che voleva aprire prima del login;
        // se non ce n'è una, va alla home del modulo.
        // absolute: false produce un URL relativo (/rentroom) come nello standerd Breeze:
        // non dipende da come Laravel ricostruisce host e protocollo (utile dietro un proxy o un tunnel).
        return redirect()->intended(route('rentroom.home', absolute: false));
    }

    /**
     * Esegue il logout dal modulo RentRoom.
     * Invalida l'intera sessione di RentRoom: grazie al cookie dedicato
     * (vedi SessionePerModulo) non tocca la sessione degli altri moduli.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('rentroom')->logout();

        // Svuota la sessione e ne genera una nuova, come nello standard Breeze.
        $request->session()->invalidate();
        // Nuovo token CSRF, così i vecchi form aperti non sono più validi.
        $request->session()->regenerateToken();

        return redirect(route('rentroom.home', absolute: false));
    }
}
