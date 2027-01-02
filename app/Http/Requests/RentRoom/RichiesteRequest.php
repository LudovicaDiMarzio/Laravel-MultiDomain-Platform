<?php

namespace App\Http\Requests\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Override;

/**
 * Filtro, ordinamento e richiesta da evidenziare della bacheca delle richieste. Arrivano dall'indirizzo
 * della pagina (GET): si controlla solo che i valori siano quelli che la pagina può produrre, come per 
 * CatalogoRequest. Tutti i campi sono facoltativi.
 */
class RichiesteRequest extends FormRequest
{
    /**
     * Chi può vedere la bacheca lo decide AnnuncioPolicy::vedeRichieste(), con il middleware del controller.
     * 
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Regole dei campi.
     * 
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'tipologie' => ['nullable', 'array'],
            'tipologie.*' => [Rule::enum(TipologiaAlloggio::class)],
            'sort' => ['nullable', Rule::in(Annuncio::ORDINAMENTI_RICHIESTE)],
            // La richiesta da evidenziare (la home manda l'id): se non esiste il controller la ignora.
            'evidenzia' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Se un valore non è valido (indirizzo modificato a mano) si riapre la bacheca senza filtri, spiegando perché. 
     * 
     * @param Validator $validator
     * @return void
     * @throws HttpResponseException
     */
    #[Override]
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            redirect()->route('rentroom.richieste.index')
                ->with('errore', 'Alcuni filtri indicati non erano validi: sono stati azzerati.')
        );
    }
}