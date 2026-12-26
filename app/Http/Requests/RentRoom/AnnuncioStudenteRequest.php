<?php

namespace App\Http\Requests\RentRoom;

use Illuminate\Contracts\Validation\ValidationRule;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Valida i form con cui uno studente pubblica un annuncio. Una sola classe per i tre tipi,
 * che si distinguono per il parametro di rotta {tipo} (cercasi, coinquilino, subentro):
 * - cercasi (ricerca_alloggio): nessun appartamento, preferenze facoltative;
 * - coinquilino e subentro: l'appartamento si ricava dal codice che il proprietario ha fornito
 *   agli inquilini e la stanza deve appartenere a quell'appartamento.
 * 
 * Qui si controllano solo i formati e che codice e stanza esistano. Le regole di business (posto letto in una
 * stanza singola, coinquilini presenti, limiti sugli annunci già aperti dello studente) le applica
 * PubblicazioneAnnunci nella sua transazione; la disponibilità rispetto agli annunci di altri si
 * controlla quando il proprietario approva.
 */
class AnnuncioStudenteRequest extends AnnuncioRequest
{
    /**
     * L'appartamento trovato con il codice, memorizzato per non ripetere la query.
     * 
     * @var Appartamento|null
     */
    private ?Appartamento $appartamento = null;

    /**
     * Il tipo di annuncio che si sta pubblicando, ricavato dal parametro di rotta {tipo}. 
     * La rotta accetta solo valori validi, quindi abort(404) non dovrebbe mai scattare.
     * 
     * @return TipoAnnuncio
     */
    public function tipoAnnuncio(): TipoAnnuncio
    {
        return TipoAnnuncio::daSlug((string) $this->route('tipo')) ?? abort(404);
    }

    /**
     * L'appartamento a cui il codice inviato corrisponde, oppure null se il codice non esiste.
     * Il controller lo usa per impostare appartamento_id: l'id non arriva mai dal form. 
     * 
     * @return Appartamento|null
     */
    public function appartamento(): ?Appartamento
    {
        // ??= significa 'non esiste o vale null' (cioè 'se non è già stato trovato').
        return $this->appartamento ??= Appartamento::daCodice($this->input('codice'));  
    }

    /**
     * Il Subentro deve dire quando si libera l'alloggio.
     * 
     * @return bool
     */
    protected function disponibileDalObbligatoria(): bool
    {
        return $this->tipoAnnuncio() === TipoAnnuncio::Subentro;
    }

    /**
     * Prima della validazione porta il codice in maiuscolo e senza spazi e divide la scelta del menu.
     * 
     * @return void
     */
    public function prepareForValidation(): void
    {
        if (is_string($this->input('codice'))) {
            $this->merge(['codice' => Str::upper(trim($this->input('codice')))]);
        }

        // Il menu "Cosa offri" invia un solo valore "tipologia:id" (es. "posto_letto:12"): lo divide
        // nei due campi che le regole conoscono.
        if (is_string($this->input('alloggio')) && str_contains($this->input('alloggio'), ':')) {
            [$tipologia, $stanza] = explode(':', $this->input('alloggio'), 2);
            $this->merge(['tipologia' => $tipologia, 'stanza_id' => $stanza]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tipo = $this->tipoAnnuncio();

        $specifiche = match ($tipo) {
            // Cercasi: niente appartamento. Cosa si cerca e vicino a quale polo sono facoltativi.
            TipoAnnuncio::RicercaAlloggio => [
                'tipologia' => ['nullable', Rule::enum(TipologiaAlloggio::class)],
                'polo_preferito_id' => ['nullable', 'integer', Rule::exists('rentroom.poli_universitari', 'id')],
            ],

            // Coinquilino e Subentro: l'alloggio è una stanza o un posto letto dell'appartamento del codice.
            default => [
                'codice' => ['required', 'string', Rule::exists('rentroom.appartamenti', 'codice')],
                'tipologia' => [
                    'required',
                    Rule::in([TipologiaAlloggio::Stanza->value, TipologiaAlloggio::PostoLetto->value]),
                ],
                // Se il codice non esiste, appartamento() è null: il where non trova nulla e
                // l'errore principale resta quello sul codice.
                'stanza_id' => [
                    'required',
                    'integer',
                    Rule::exists('rentroom.stanze', 'id')->where('appartamento_id', $this->appartamento()?->id),
                ],
                // Persone che vivono già nell'appartamento, autore compreso (quindi almeno 1).
                // Obbligatorio solo per chi cerca un coinquilino; se è coerente con i posti letto lo verifica il Service (C5).
                'coinquilini_presenti' => [
                    $tipo === TipoAnnuncio::RicercaCoinquilino ? 'required' : 'nullable',
                    'integer',
                    'min:1',
                    'max:10',
                ],
            ] + $this->campiAlloggio(),
        };

        return $this->campiComuni() + $specifiche;
    }

    /**
     * Messaggi di errore in italiano: quelli comuni più quelli dei campi degli annunci degli studenti.
     * 
     * @return array<string, string>
     */
    public function messages(): array
    {
        return parent::messages() + [
            'codice.required' => 'Inserisci il codice dell\'appartamento.',
            'codice.exists' => 'Codice appartamento non valido: controlla di averlo scritto bene.',
            'tipologia.required' => 'Indica se si tratta di una stanza o di un posto letto.',
            'tipologia.in' => 'Scegli tra stanza e posto letto.',
            'tipologia.enum' => 'Scegli un tipo di alloggio valido.',
            'stanza_id.required' => 'Scegli la stanza.',
            'stanza_id.exists' => 'La stanza scelta non appartiene all\'appartamento.',
            'polo_preferito_id.exists' => 'Il polo scelto non è valido.',
            'coinquilini_presenti.required' => 'Indica quante persone vivono già nell\'appartamento (te compreso).',
            'coinquilini_presenti.min' => 'Devi contare almeno te stesso: il minimo è 1.',
        ];
    }
}
