<?php

namespace App\Http\Requests\RentRoom;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Valida i dati di un appartamento inviati dal form, per la creazione e per la modifica,
 * inclusa la forma delle stanze (formati e limiti dei campi).
 * La compatibilità della modifica con gli annunci aperti (non rimuovere stanze con annunci, non scendere 
 * sotto i posti letto già in uso) non è qui: la verificano AppartamentoController e RegoleIntegrita, dentro la
 * transazione che blocca l'appartamento, perché con una richiesta simultanea il controllo di una Request non basta.
 */
class AppartamentoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * I permessi (chi può modificare quale appartamento) li verifica il controller con la Policy tramite middleware.
     * 
     * @return bool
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

            // La posizione è obbligatoria: serve alla mappa ed alla distanza dai poli.
            'latitudine' => ['required', 'numeric', 'between:-90,90'],
            'longitudine' => ['required', 'numeric', 'between:-180,180'],

            // Composizione delle stanze: almeno una stanza richiesta per ogni appartamento
            'stanze' => ['required', 'array', 'min:1'],
            'stanze.*.id' => ['nullable', 'integer'],
            // "distinct:ignore_case": due stanze non possono avere lo stesso nome, senza distinguere maiuscole e
            // minuscole. Altrimenti gli annunci le indicherebbero allo stesso modo e non si capirebbe di quale si parla.
            'stanze.*.nome' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'stanze.*.posti_letto' => ['required', 'integer', 'min:1', 'max:10'],
            'stanze.*.superficie' => ['nullable', 'integer', 'min:4', 'max:500'],
        ];
    }

    /**
     * Messaggi di errore in italiano.
     * 
     * @return array<string,string>
     */
    public function messages(): array
    {
        return [
            'citta.required' => 'Inserisci la città.',
            'indirizzo.required' => 'Inserisci l\'indirizzo dell\'appartamento.',
            'numero_bagni.required' => 'Indica il numero di bagni.',
            'numero_bagni.min' => 'Deve esserci almeno 1 bagno.',

            // Le coordinate arrivano insieme dal pin: stesso messaggio, la vista ne mostra uno solo.
            'latitudine.required' => 'Scegli la posizione dell\'appartamento sulla mappa.',
            'longitudine.required' => 'Scegli la posizione dell\'appartamento sulla mappa.',
            'latitudine.numeric' => 'La posizione indicata non è valida: selezionala di nuovo sulla mappa.',
            'longitudine.numeric' => 'La posizione indicata non è valida: selezionala di nuovo sulla mappa.',
            'latitudine.between' => 'La posizione indicata non è valida: selezionala di nuovo sulla mappa.',
            'longitudine.between' => 'La posizione indicata non è valida: selezionala di nuovo sulla mappa.',
            
            'stanze.required' => 'Inserisci almeno una stanza per l\'appartamento.',
            'stanze.min' => 'Inserisci almeno una stanza per l\'appartamento.',
            'stanze.*.nome.required' => 'Ogni stanza deve avere un nome (es. Camera 1).',
            'stanze.*.nome.distinct' => 'Due stanze non possono avere lo stesso nome.',
            'stanze.*.posti_letto.required' => 'Indica i posti letto per ogni stanza.',
            'stanze.*.posti_letto.min' => 'Ogni stanza deve avere almeno 1 posto letto.',
        ];
    }
}
