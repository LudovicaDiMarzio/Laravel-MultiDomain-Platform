<?php

namespace App\Http\Requests\RentRoom;

use App\Models\RentRoom\Enums\TipologiaAlloggio;
use App\Models\RentRoom\Stanza;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Valida il form con cui un proprietario pubblica l'offerta di un alloggio.
 * Controlla che l'appartamento sia suo o che la stanza appartenga a quell'appartamento.
 * Le regole anti-doppioni (annunci già attivi sullo stesso alloggio) le applica
 * il Service DisponibilitaAlloggio nella transazione del controller, dove c'è il blocco contro le richieste simultanee.
 */
class OffertaAlloggioRequest extends FormRequest
{
    /**
     * I permessi li verifica il middleware "can:creaOfferta" del controller.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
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
            // Il where garantisce che l'appartamento sia dell'utente loggato.
            'appartamento_id' => [
                'required',
                'integer',
                Rule::exists('rentroom.appartamenti', 'id')->where('proprietario_id', $utente->id),
            ],
            'tipologia' => ['required', Rule::enum(TipologiaAlloggio::class)],

            // Obbligatoria per stanza e posto letto, e deve appartenere all'appartamento scelto.
            'stanza_id' => [
                Rule::requiredIf($serveStanza),
                'nullable',
                'integer',
                Rule::exists('rentroom.stanze', 'id')->where('appartamento_id', $this->input('appartamento_id')),
            ],

            'titolo' => ['required', 'string', 'max:150'],
            'descrizione' => ['nullable', 'string', 'max:2000'],
            'prezzo_mensile' => ['required', 'integer', 'min:1', 'max:10000'],
            'spese_incluse' => ['nullable', 'boolean'], // vuoto = non specificato
            'deposito_cauzionale' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'disponibile_dal' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    // TODO: DA AGGIUNGERE CONTROLLO SU APPARTAMENTO (PER L'APPARTAMENTO INTERO LA STANZA NON HA SENSO). POI VA TOLTO IL CONTROLLO DA OffertaAlloggioController::store().

    /**
     * Controllo eseguito dopo le regole base: un posto letto si offre solo in una stanza
     * condivisa. Se la stanza ha un solo posto, va offerta come stanza.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()
                    || $this->input('tipologia') !== TipologiaAlloggio::PostoLetto->value) {
                    return;
                }

                $posti = Stanza::whereKey($this->input('stanza_id'))->value('posti_letto');

                if ($posti < 2) {
                    $validator->errors()->add(
                        'stanza_id',
                        'Un posto letto si offre in una stanza con almeno 2 posti letto: per questa stanza scegli "Stanza".'
                    );
                }
            },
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
            'appartamento_id.required' => 'Scegli l\'appartamento.',
            'appartamento_id.exists' => 'L\'appartamento scelto non è valido.',
            'tipologia.required' => 'Indica cosa offri.',
            'tipologia.enum' => 'Scegli tra appartamento intero, stanza o posto letto.',
            'stanza_id.required' => 'Scegli la stanza.',
            'stanza_id.exists' => 'La stanza scelta non appartiene all\'appartamento.',
            'titolo.required' => 'Inserisci un titolo per l\'annuncio.',
            'prezzo_mensile.required' => 'Indica il prezzo mensile.',
            'prezzo_mensile.min' => 'Il prezzo deve essere di almeno 1 euro.',
            'disponibile_dal.after_or_equal' => 'La data di disponibilità non può essere nel passato.',
        ];
    }
}