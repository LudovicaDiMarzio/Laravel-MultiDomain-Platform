<?php

namespace App\Http\Requests\RentRoom\Auth;

use App\Models\RentRoom\Enums\RuoloUtente;
use App\Models\RentRoom\Utente;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Richiesta di registrazione di un nuovo utente RentRoom (studente o proprietario).
 * Valida i dati del form. I campi restituiti da validated() corrispondono alle 
 * colonne compilabili di Utente: la conferma della password serve solo al controllo.
 */
class RegisterRequest extends FormRequest
{
    // Età minima per registrarsi
    public const ETA_MINIMA = 18;
    // Domini email ammessi per chi si registra come studente
    public const DOMINI_STUDENTI = ['@univaq.it', '@student.univaq.it'];

    /**
     * Determine if the user is authorized to make this request.
     * La registrazione è aperta a tutti: il blocco per chi è già loggato
     * sta nelle rotte (guest:rentroom).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepara i dati prima della validazione: l'email viene portata in minuscolo,
     * così viene salvata sempre allo stesso modo. Gli spazi a inizio e fine li
     * toglie già Laravel.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower((string) $this->input('email')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Rule::enum accetta solo i valori di RuoloUtente (studente, proprietario).
            'ruolo' => ['required', Rule::enum(RuoloUtente::class)],
            'nome' => ['required', 'string', 'max:255'],
            'cognome' => ['required', 'string', 'max:255'],

            // Rule::unique con il Model Utente usa la connessione e la tabella del Model
            // (rentroom.utenti); con un nome di tabella a mano cercherebbe mel db di default.
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique(Utente::class, 'email'), // Unica tra tutti gli utenti RentRoom
                // Solo per gli studenti: l'email deve finire con uno dei domini UnivAQ.
                // Il controllo vale perché prepareForValidation() ha già messo l'email in minuscolo.
                Rule::when(
                    $this->input('ruolo') === RuoloUtente::Studente->value,
                    ['ends_with:'.implode(',', self::DOMINI_STUDENTI)]
                ),
            ],

            // Facoltativo: solo cifre e spazi, con un + iniziale opzionale.
            'telefono' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 ]{6,20}$/'],

            // La data di nascita deve essere almeno ETA_MINIMA anni fa.
            'data_nascita' => ['required', 'date', 'before_or_equal:'.now()->subYears(self::ETA_MINIMA)->toDateString()],

            // "confirmed" richiede un campo password_confirmation uguale a password.
            // min:8 equivale a Password::defaults() della piattaforma, ma permette il messaggio in italiano.
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * Messaggi di errore in italiano (stessa scelta di LoginRequest).
     * Le prime tre voci sono generiche, valgono per ogni campo; le altre sono specifiche.
     * 
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Il campo :attribute è obbligatorio.',
            'string' => 'Il campo :attribute non è valido.',
            'max' => 'Il campo :attribute non può superare :max caratteri.',
            'ruolo.required' => 'Scegli se sei uno studente o un proprietario.',
            'ruolo.enum' => 'Scegli se sei uno studente o un proprietario.',
            'email.email' => 'Inserisci un indirizzo email valido.',
            'email.unique' => 'Questa email è già registrata.',
            'email.ends_with' => "Gli studenti devono usare l'email universitaria (".implode(' o ', self::DOMINI_STUDENTI).').',
            'telefono.regex' => 'Inserisci un numero valido: solo cifre, spazi e un eventuale + iniziale.',
            'data_nascita.date' => 'Inserisci una data di nascita valida.',
            'data_nascita.before_or_equal' => 'Devi avere almeno '.self::ETA_MINIMA.' anni per registrarti.',
            'password.min' => 'La password deve avere almeno :min caratteri.',
            'password.confirmed' => 'Le due password non coincidono.',
        ];
    }

    /**
     * Nomi dei campi da mostrare nei messaggi generici (dove compare :attribute).
     * 
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'data_nascita' => 'data di nascita',
        ];
    }
}
