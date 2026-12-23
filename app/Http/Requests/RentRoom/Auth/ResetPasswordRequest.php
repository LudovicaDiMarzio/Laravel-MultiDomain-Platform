<?php

namespace App\Http\Requests\RentRoom\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Scelta della nuova password: valida token, email e nuova password.
 * Il token e l'email arrivano dal link ricevuto per mail e viaggiano nel form
 * come campi nascosti.
 */
class ResetPasswordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * Aperta a tutti: è il token a dimostrare che la richiesta è legittima.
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
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],

            // Stessa regola di RegisterRequest: se cambia, va cambiata in entrambe.
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * Messaggi di errore in italiano.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'token.required' => 'Il link non è valido. Richiedine uno nuovo.',
            'email.required' => 'Il link non è valido. Richiedine uno nuovo.',
            'email.email' => 'Il link non è valido. Richiedine uno nuovo.',
            'password.required' => 'Inserisci la nuova password.',
            'password.min' => 'La password deve avere almeno :min caratteri.',
            'password.confirmed' => 'Le due password non coincidono.',
        ];
    }
}
