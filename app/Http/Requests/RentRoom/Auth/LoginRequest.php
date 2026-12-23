<?php

namespace App\Http\Requests\RentRoom\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Richiesta di login per il modulo RentRoom.
 * 
 * Valida i dati del form di accesso e tenta l'autenticazione con il guard 'rentroom'.
 * Limita i tentativi falliti ripetuti con il rate limiter di Laravel.
 * 
 * Nota: da non confondere con App\Http\Requests\Auth\LoginRequest, che appartiene a
 * StudyRoom ed usa i guard 'studente' ed 'amministratore'.
 */
class LoginRequest extends FormRequest
{
    // Numero di tentativi di login falliti consentiti prima di bloccare l'utente.
    private const MAX_TENTATIVI = 5;

    /**
     * Determine if the user is authorized to make this request.
     * Il login è aperto a tutti: i controlli sugli ospiti sono nelle rotte (guest:rentroom).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Messaggi di errore in italiano.
     * Sono qui e non nelle traduzioni globali, perché la lingua dell'applicazione
     * (APP_LOCALE) è condivisa con gli altri moduli e non va cambiata per RentRoom.
     * 
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Inserisci la tua email.',
            'email.email' => 'Inserisci un indirizzo email valido.',
            'password.required' => 'Inserisci la tua password.',
        ];
    }

    /**
     * Tenta l'autenticazione con le credenziali ricevute.
     * Se riesce, l'utente risulta loggato sul guard 'rentroom'. La rigenerazione 
     * della sessione resta al controller.
     * 
     * @throws ValidationException se i tentativi sono troppi o le credenziali sono errate.
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();
        
        // Il guard va indicato sempre; senza, Laravel userebbe quello predefinito ('web'),
        // che cerca nella tabella users e non in utenti (di rentroom).
        $loggato = Auth::guard('rentroom')->attempt(
            $this->only('email', 'password'),
            $this->boolean('remember') //casella "Ricordami" del form
        );

        if (! $loggato) {
            RateLimiter::hit($this->throttleKey());

            // Messaggio generico: non rivela se ad essere sbagliata è l'email o la password.
            throw ValidationException::withMessages([
                'email' => 'Email o password non corretti.',
            ]);
        }

        // Login riuscito: azzera il contatore dei tentativi falliti.
        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Verifica che non si siano superati i tentativi consentiti.
     * 
     * @throws ValidationException se l'utente è temporaneamente bloccato.
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_TENTATIVI)) {
            return;
        }

        // L'evento Lockout permette ad altre parti dell'app di reagire (log, avvisi).
        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => "Troppi tentativi di accesso. Riprova tra {$seconds} secondi.",
        ]);
    }

    /**
     * Chiave con cui il rate limiter conta i tentativi: email + indirizzo IP.
     * Il prefisso 'rentroom' tiene separati i contatori dai moduli che usano lo 
     * stesso formato di chiave (StudyRoom), che condividono lo stesso archivio.
     */
    public function throttleKey(): string
    {
        // transliterate() toglie gli accenti ed i caratteri non ASCII dalla chiave.
        return Str::transliterate('rentroom|'.Str::lower($this->string('email')).'|'.$this->ip());
    }

}
