<?php

namespace App\Http\Controllers\RentRoom\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\Auth\ForgotPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * Gestisce la richiesta del link per reimpostare la password ("password dimenticata").
 */
class PasswordResetLinkController extends Controller
{
    /**
     * Mostra il form in cui inserire la propria email.
     */
    public function create(): View
    {
        return view('rentroom.auth.forgot-password');
    }

    /**
     * Invia per email il link di reimpostazione, se l'indirizzo corrisponde a un account.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        // Il broker "rentroom_utenti" (config/auth.php) cerca l'utente nel database di RentRoom,
        // genera il token e spedisce la mail con la notifica ReimpostaPassword.
        Password::broker('rentroom_utenti')->sendResetLink($request->only('email'));

        // La risposta è sempre la stessa, qualunque sia l'esito (inviata, utente inesistente,
        // troppe richieste ravvicinate): così la pagina non rivela quali email sono registrate.
        return back()->with('status', 'reset-link-sent');
    }
}
