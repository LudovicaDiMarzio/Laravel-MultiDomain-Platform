<?php

namespace App\Http\Controllers\RentRoom\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\Auth\ResetPasswordRequest;
use App\Models\RentRoom\Utente;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Gestisce la scelta della nuova password dopo il click sul link ricevuto per email.
 */
class NewPasswordController extends Controller
{
    /**
     * Mostra il form per scegliere la nuova password.
     * Il token è nel percorso dell'indirizzo, l'email nei parametri (?email=...).
     */
    public function create(Request $request): View
    {
        return view('rentroom.auth.reset-password', [
            'token' => $request->route('token'),
            'email' => $request->query('email'),
        ]);
    }

    /**
     * Imposta la nuova password se il token è valido.
     */
    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $stato = Password::broker('rentroom_utenti')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),

            // Eseguita dal broker solo se il token è valido.
            function (Utente $utente) use ($request) {
                // forceFill() perché remember_token non è in $fillable. La password non si
                // cifra qui: lo fa il cast 'hashed' del Model. Il nuovo remember_token rende
                // inutilizzabili i cookie "Ricordami" creati con la vecchia password.
                $utente->forceFill([
                    'password' => $request->password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($utente));
            }
        );

        if ($stato === Password::PASSWORD_RESET) {
            return redirect()->route('rentroom.login')->with('status', 'password-reset');
        }

        // Token non valido o scaduto, oppure email che non corrisponde al token.
        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Il link non è valido o è scaduto. Richiedine uno nuovo.']);
    }
}
