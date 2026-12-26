<?php

namespace App\Http\Requests\RentRoom;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Parte comune delle Form Request con cui si pubblica un annuncio: i campi che hanno lo stesso formato e
 * gli stessi messaggi per l'offerta del proprietario e per gli annunci degli studenti.
 *
 * Le Request controllano soltanto il formato dei dati e che gli identificativi esistano (appartamento,
 * stanza, codice). Le regole di business (coerenza, disponibilità, limiti dell'autore) non sono qui: le
 * applica PubblicazioneAnnunci dentro la transazione, con i dati bloccati, perché solo lì il risultato è
 * affidabile.
 */
abstract class AnnuncioRequest extends FormRequest
{
    /**
     * I permessi li verificano i middleware "can:..." del controller, prima della validazione.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Campi con lo stesso formato in tutti gli annunci con alloggio e di ricerca.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function campiComuni(): array
    {
        return [
            'titolo' => ['required', 'string', 'max:150'],
            'descrizione' => ['nullable', 'string', 'max:2000'],
            'prezzo_mensile' => ['required', 'integer', 'min:1', 'max:10000'],
            'disponibile_dal' => [$this->disponibileDalObbligatoria() ? 'required' : 'nullable', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * Campi degli annunci che offrono un alloggio (non delle ricerche): spese e deposito.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function campiAlloggio(): array
    {
        return [
            'spese_incluse' => ['nullable', 'boolean'], // vuoto = non specificato
            'deposito_cauzionale' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ];
    }

    /**
     * Indica se la data di disponibilità è obbligatoria. Per impostazione predefinita no: la sottoclasse
     * la rende obbligatoria dove serve (il Subentro, che deve dire quando si libera l'alloggio).
     *
     * @return bool
     */
    protected function disponibileDalObbligatoria(): bool
    {
        return false;
    }

    /**
     * Messaggi di errore in italiano dei campi comuni. Le sottoclassi li completano con i propri.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'titolo.required' => 'Inserisci un titolo per l\'annuncio.',
            'prezzo_mensile.required' => 'Indica il prezzo mensile.',
            'prezzo_mensile.min' => 'Il prezzo deve essere di almeno 1 euro.',
            'disponibile_dal.required' => 'Indica da quando si libera l\'alloggio.',
            'disponibile_dal.after_or_equal' => 'La data non può essere nel passato.',
        ];
    }
}
