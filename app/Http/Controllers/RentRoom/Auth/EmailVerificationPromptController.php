<?php

namespace App\Http\Controllers\RentRoom\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Mostra la pagina "Controlla la tua email" a chi non ha ancora verificato l'indirizzo.
 */
class EmailVerificationPromptController extends Controller
{
    /**
     * Se l'email è già verificata va alla home del modulo, altrimenti mostra l'avviso.
     * È un controller "a singola azione" (__invoke): la rotta lo richiama senza nome di metodo.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        // La rotta è protetta da auth:rentroom, quindi l'utente c'è sempre.
        $utente = $request->user('rentroom');

        return $utente->hasVerifiedEmail()
            ? redirect()->route('rentroom.home')
            : view('rentroom.auth.verify-email', compact('utente'));
    }
}
