<?php

namespace App\Http\Controllers\RentRoom\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Reinvia la mail di verifica dell'indirizzo email.
 */
class EmailVerificationNotificationController extends Controller
{
    /**
     * Manda un nuovo link di verifica, se l'email non è già verificata.
     */
    public function store(Request $request): RedirectResponse
    {
        $utente = $request->user('rentroom');

        if ($utente->hasVerifiedEmail()) {
            return redirect()->intended(route('rentroom.home', absolute: false));
        }

        $utente->sendEmailVerificationNotification();

        // "status" viene letto dalla vista verify-email per mostrare la conferma del reinvio.
        return back()->with('status', 'verification-link-sent');
    }
}
