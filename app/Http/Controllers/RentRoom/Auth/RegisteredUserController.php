<?php

namespace App\Http\Controllers\RentRoom\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RentRoom\Auth\RegisterRequest;
use App\Models\RentRoom\Utente;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Gestisce la registrazione dei nuovi utenti di RentRoom (studenti e proprietari).
 * Adattato dal RegisteredUserController di StudyRoom: un solo Model (Utente) per 
 * entrambi i ruoli, che si distinguono per la colonna "ruolo"; la validazione 
 * è in RegisterRequest.
 */
class RegisteredUserController extends Controller
{
    /**
     * Mostra il form di registrazione.
     */
    public function create(): View
    {
        return view('rentroom.auth.register');
    }

    /**
     * Crea il nuovo utente e lo fa accedere.
     * Quando arriva qui, RegisterRequest ha già validato i dati.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        // validated() restituisce solo i campi con regole, che corrispondono a $fillable
        // di Utente. La password non si cifra qui: lo fa il cast 'hashed' del Model.
        $utente = Utente::create($request->validated());

        // Evento standard di Laravel. Poiché Utente implementa MustVerifyEmail,
        // parte da solo l'invio della mail di verifica.
        event(new Registered($utente));

        Auth::guard('rentroom')->login($utente);

        // Nuovo ID di sessione dopo il login, come nel login normale (session fixation).
        $request->session()->regenerate();

        // Dopo la registrazione si va alla pagina che chiede di verificare l'email.
        return redirect(route('rentroom.verification.notice', absolute: false));        
    }
}
