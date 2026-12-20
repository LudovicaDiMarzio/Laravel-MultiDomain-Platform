<?php

namespace App\Http\Requests\RentRoom;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\TipoAnnuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use App\Models\RentRoom\Stanza;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Valida i form con cui uno studente pubblica un annuncio. Una sola classe per i tre tipi,
 * che si distinguono per il parametro di rotta {tipo} (cercasi, coinquilino, subentro):
 * - cercasi (ricerca_alloggio): nessun appartamento, preferenza facoltative;
 * - coinquilino e subentro: l'appartamento si ricava dal codice che il proprietario ha fornito
 *   agli inquilini e la stanza deve appartenere a quell'appartamento.
 * Qui si controlla la coerenza dei dati inviati (stanza dell'appartamento, posti letto, capienza).
 * I limiti agli annunci già aperti dello stesso studente li applica LimitiAnnunciAutore nella
 * transazione del controller; le regole anti-doppioni con gli annunci di tutti gli altri
 * (DisponibilitaAlloggio) si applicano quando il proprietario  approva l'annuncio.
 */
class AnnuncioStudenteRequest extends FormRequest
{
    /**
     * L'appartamento trovato con il codice, memorizzato per non ripetere la query.
     * 
     * @var Appartamento|null
     */
    private ?Appartamento $appartamento = null;

    /**
     * Determine if the user is authorized to make this request.
     * I permessi li verifica il middlware "can:creaAnnuncioStudente" del controller.
     * 
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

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
        return $this->appartamento ??= Appartamento::daCodice($this->input('codice')); // ??= significa 'non esiste o vale null'. 
    }

    /**
     * Prima della validazione porta il codice in maiuscolo e senza spazi.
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

        // Campi comuni ai tre tipi. Nel cercasi, il prezzo è il budget massimo.
        // Il subentro richiede la data in cui l'alloggio si libera.
        $comuni = [
            'titolo' => ['required', 'string', 'max:150'],
            'descrizione' => ['nullable', 'string', 'max:2000'],
            'prezzo_mensile' => ['required', 'integer', 'min:1', 'max:10000'],
            'disponibile_dal' => [
                $tipo === TipoAnnuncio::Subentro ? 'required' : 'nullable',
                'date',
                'after_or_equal:today',
            ],
        ];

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
                'spese_incluse' => ['nullable', 'boolean'], // vuoto = non specificato
                'deposito_cauzionale' => ['nullable', 'integer', 'min:0', 'max:10000'],
                // Persone che vivono già nell'appartamento, autore compreso (quindi almeno 1).
                // Obbligatorio solo per chi cerca un coinquilino: serve a verificare che ci sia un posto libero.
                // Nel subentro l'autore lascia il proprio posto, quindi un posto libero c'è per costruzione.
                'coinquilini_presenti' => [
                    $tipo === TipoAnnuncio::RicercaCoinquilino ? 'required' : 'nullable',
                    'integer',
                    'min:1',
                    'max:10',
                    ],
            ],
        };

        return $comuni + $specifiche;
    }

    /**
     * Controlli dopo le regole base (solo per coinquilino e subentro, che hanno un appartamento):
     * - un posto letto si offre solo in una stanza condivisa (almeno 2 posti), come per l'offerta
     *   del proprietario. Nel cercasi "posto letto" indica solo cosa si sta cercando;
     * - capienza: chi cerca un coinquilino deve avere almeno un posto libero, quindi le persone già
     *   presenti devono essere meno dei posti letto dell'appartamento; nel subentro, se indicate,
     *   non possono superarli.
     * 
     * @return array>int, callable(Validator): void> 
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $tipo = $this->tipoAnnuncio();

                if ($validator->errors()->isNotEmpty() || $tipo === TipoAnnuncio::RicercaAlloggio) {
                    return;
                }
                
                // Posto letto in una stanza con un solo posto: va offerto come stanza.
                if ($this->input('tipologia') === TipologiaAlloggio::PostoLetto->value) {
                    $posti = Stanza::whereKey($this->input('stanza_id'))->value('posti_letto');

                    if ($posti < 2) {
                        $validator->errors()->add(
                            'stanza_id',
                            'Un posto letto si trova in una stanza con almeno 2 posti letto: per questa stanza scegli "Stanza".'
                        );
                    }
                }

                // Capienza dell'appartamento: dati già validati, quindi appartamento() esiste.
                $presenti = $this->input('coinquilini_presenti');

                if ($presenti === null || $presenti === '') {
                    return; // nel subentro il campo è facoltativo
                }

                $presenti = (int) $presenti;
                $postiTotali = (int) $this->appartamento()->stanze()->sum('posti_letto');

                if ($tipo === TipoAnnuncio::RicercaCoinquilino && $presenti >= $postiTotali) {
                    $validator->errors()->add(
                        'coinquilini_presenti',
                        "L'appartamento ha {$postiTotali} posti letto in tutto: non c'è nessun posto libero da offrire."
                    );
                } elseif ($tipo === TipoAnnuncio::Subentro && $presenti > $postiTotali) {
                    $validator->errors()->add(
                        'coinquilini_presenti',
                        "Non possono esserci più di {$postiTotali} persone: sono i posti letto dell'appartamento."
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
            'codice.required' => 'Inserisci il codice dell\'appartamento.',
            'codice.exists' => 'Codice appartamento non valido: controlla di averlo scritto bene.',
            'tipologia.required' => 'Indica se si tratta di una stanza o di un posto letto.',
            'tipologia.in' => 'Scegli tra stanza e posto letto.',
            'stanza_id.required' => 'Scegli la stanza.',
            'stanza_id.exists' => 'La stanza scelta non appartiene all\'appartamento.',
            'polo_preferito_id.exists' => 'Il polo scelto non è valido.',
            'titolo.required' => 'Inserisci un titolo per l\'annuncio.',
            'prezzo_mensile.required' => 'Indica il prezzo mensile.',
            'prezzo_mensile.min' => 'Il prezzo deve essere di almeno 1 euro.',
            'disponibile_dal.required' => 'Indica da quando si libera l\'alloggio.',
            'disponibile_dal.after_or_equal' => 'La data non può essere nel passato.',
            'coinquilini_presenti.required' => 'Indica quante persone vivono già nell\'appartamento (te compreso).',
            'coinquilini_presenti.min' => 'Devi contare almeno te stesso: il minimo è 1.',
        ];
    }
}
