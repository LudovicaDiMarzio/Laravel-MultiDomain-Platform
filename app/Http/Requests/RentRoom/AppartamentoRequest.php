<?php

namespace App\Http\Requests\RentRoom;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Dati di un appartamento, per la creazione e per la modifica.
 */
class AppartamentoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * I permessi (chi può modificare quale appartamento) li verifica il controller con la Policy.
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
            'citta' => ['required', 'string', 'max:100'],
            'zona' => ['nullable', 'string', 'max:100'],
            'indirizzo' => ['required', 'string', 'max:255'],
            'descrizione' => ['nullable', 'string', 'max:2000'],
            'numero_bagni' => ['required', 'integer', 'min:1', 'max:10'],
            'superficie' => ['nullable', 'integer', 'min:10', 'max:1000'],

            // La posizione è facoltativa, ma se c'è servono entrambe le coordinate.
            'latitudine' => ['nullable', 'required_with:longitudine', 'numeric', 'between:-90,90'],
            'longitudine' => ['nullable', 'required_with:latitudine', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * Messaggi di errore in italiano. Le voci senza nome di campo sono generiche; quelle 
     * specifiche sui numeri servono perché "max" per un testo conta i caratteri.
     * 
     * @return array<string,string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Il campo :attribute è obbligatorio.',
            'string' => 'Il campo :attribute non è valido.',
            'max' => 'Il campo :attribute non può superare :max caratteri.',
            'integer' => 'Il campo :attribute deve essere un numero intero.',
            'numeric' => 'Il campo :attribute deve essere un numero.',
            'numero_bagni.min' => 'Inserisci almeno :min bagno.',
            'numero_bagni.max' => 'Il numero di bagni non può superare :max.',
            'superficie.min' => 'La superficie deve essere di almeno :min m².',
            'superficie.max' => 'La superficie non può superare :max m².',
            'latitudine.between' => 'La latitudine deve essere compresa tra :min e :max.',
            'longitudine.between' => 'La longitudine deve essere compresa tra :min e :max.',
            'latitudine.required_with' => 'Indica sia la latitudine sia la longitudine, oppure non indicarne nessuna delle due.',
            'longitudine.required_with' => 'Indica sia la latitudine sia la longitudine, oppure non indicarne nessuna delle due.',
        ];
    }

    /**
     * Nomi dei campi da mostrare nei messaggi generici.
     * 
     * @return array<string,string>
     */
    public function attributes(): array
    {
        return [
            'citta' => 'città',
            'numero_bagni' => 'numero di bagni',
        ];
    }
}
