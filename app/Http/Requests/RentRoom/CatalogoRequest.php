<?php

namespace App\Http\Requests\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Override;

/**
 * Filtri ed ordinamento del catalogo degli alloggi. Arrivano dall'indirizzo della pagina (GET), mai da un 
 * form che modifica dati, quindi qui si controlla solo che i valori siano quelli che la pagina può 
 * produrre: un valore inventato a mano nell'indirizzo non deve arrivare alla query.
 * Tutti i filtri sono facoltativi: un campo vuoto vale "nessun filtro". 
 */
class CatalogoRequest extends FormRequest
{
    /**
     * Il catalogo è pubblico: chi può vederlo lo decide AnnuncioPolicy::vedeCatalogo(), nel controller.
     * 
     * @return bool
     */
    public function authorize(): bool 
    {
        return true;
    }

    /**
     * Regole dei filtri.
     * 
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // Barra di ricerca
            'dove' => ['nullable', 'string', 'max:100'],
            'polo' => ['nullable', 'integer', 'exists:rentroom.poli_universitari,id'],
            'tipologia' => ['nullable', Rule::enum(TipologiaAlloggio::class)],

            // Colonna dei filtri. Nel catalogo non ci sono i "cercasi alloggio" (bacheca a parte): solo i tipi con un alloggio.
            'tipi' => ['nullable', 'array'],
            'tipi.*' => [Rule::in(array_map(fn (TipoAnnuncio $tipo) => $tipo->value, TipoAnnuncio::conAlloggio()))],
            // Le fasce arrivano sia dalla colonna dei filtri (checkbox), sia dal menu "Prezzo" della barra di ricerca della home,
            // che con l'opzione "Tutti" invia un valore vuoto: per questo ogni elemento può essere null.
            'fasce' => ['nullable', 'array'],
            'fasce.*' => ['nullable', Rule::in(array_keys(Annuncio::FASCE_PREZZO))],
            'spese_incluse' => ['nullable', 'boolean'],
            'disponibilita' => ['nullable', Rule::in(array_keys(Annuncio::DISPONIBILITA_FILTRI))],

            // Ordinamento
            'sort' => ['nullable', Rule::in(Annuncio::ORDINAMENTI)],
        ];
    }

    /**
     * Se un filtro non è valido (indirizzo modificato a mano), non si rimanda "indietro" con gli errori,
     * come fa Laravel di solito, bensì si riapre il catalogo senza filtri e si spiega il perché. 
     * 
     * @param Validator $validator
     * @return void
     * @throws HttpResponseException
     */
    #[Override]
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            redirect()->route('rentroom.annunci.index')
                ->with('errore', 'Alcuni filtri indicati non erano validi: sono stati azzerati.')
        );
    }
}