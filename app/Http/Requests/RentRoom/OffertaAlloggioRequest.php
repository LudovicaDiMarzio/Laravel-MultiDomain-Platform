<?php

namespace App\Http\Requests\RentRoom;

use App\Models\RentRoom\Enums\TipologiaAlloggio;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Valida il form con cui un proprietario pubblica l'offerta di un alloggio: formati dei campi e, per gli
 * identificativi, che l'appartamento sia suo e che la stanza appartenga a quell'appartamento.
 * Tutte le regole di business (stanza e posto letto coerenti, annunci già attivi sullo stesso alloggio) le 
 * applica PubblicazioneAnnunci nella sua transazione.
 */
class OffertaAlloggioRequest extends AnnuncioRequest
{
    /**
     * Per l'appartamento intero la stanza non ha senso: se il form ne invia una
     * (per esempio un valore rimasto nel menu), la scarta prima della validazione.
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('tipologia') === TipologiaAlloggio::AppartamentoIntero->value) {
            $this->merge(['stanza_id' => null]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $utente = $this->user('rentroom');

        // Si offre una stanza (o un suo posto letto) solo se la tipologia lo richiede.
        $serveStanza = in_array(
            $this->input('tipologia'),
            [TipologiaAlloggio::Stanza->value, TipologiaAlloggio::PostoLetto->value],
            true
        );

        return [
            // "rentroom.appartamenti" = connessione "rentroom", tabella "appartamenti".
            // Il where garantisce che l'appartamento sia dell'utente loggato (C4, ripetuta poi nel Service).
            'appartamento_id' => [
                'required',
                'integer',
                Rule::exists('rentroom.appartamenti', 'id')->where('proprietario_id', $utente->id),
            ],
            'tipologia' => ['required', Rule::enum(TipologiaAlloggio::class)],

            // Obbligatoria per stanza e posto letto, e deve appartenere all'appartamento scelto.
            // Per l'appartamento intero, se arrivasse comunque, la ignora il Service.
            'stanza_id' => [
                Rule::requiredIf($serveStanza),
                'nullable',
                'integer',
                Rule::exists('rentroom.stanze', 'id')->where('appartamento_id', $this->input('appartamento_id')),
            ],
        ] + $this->campiComuni() + $this->campiAlloggio();
    }

    /**
     * Messaggi di errore in italiano: quelli comuni più quelli dei campi dell'offerta.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return parent::messages() + [
            'appartamento_id.required' => 'Scegli l\'appartamento.',
            'appartamento_id.exists' => 'L\'appartamento scelto non è valido.',
            'tipologia.required' => 'Indica cosa offri.',
            'tipologia.enum' => 'Scegli tra appartamento intero, stanza o posto letto.',
            'stanza_id.required' => 'Scegli la stanza.',
            'stanza_id.exists' => 'La stanza scelta non appartiene all\'appartamento.',
        ];
    }
}