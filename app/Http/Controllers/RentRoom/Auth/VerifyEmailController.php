<?php

namespace App\Http\Controllers\RentRoom\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Gestisce il click sul link di verifica ricevuto per email.
 */
class VerifyEmailController extends Controller
{
    /**
     * Segna come verificata l'email dell'utente autenticato.
     * EmailVerificationRequest (di Laravel) controlla che l'id e l'hash nel link
     * corrispondano all'utente loggato; la firma del link la controlla il
     * middleware "signed" della rotta.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $utente = $request->user('rentroom');

        // Se l'email è già verificata non si ripete nulla: l'evento parte una volta sola.
        if (! $utente->hasVerifiedEmail() && $utente->markEmailAsVerified()) {
            event(new Verified($utente));
        }

        return redirect()->intended(route('rentroom.home', absolute: false).'?verified=1');
    }
}
