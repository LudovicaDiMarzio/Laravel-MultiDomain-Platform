<?php

namespace App\Http\Requests\RentRoom;

use App\Models\RentRoom\Appartamento;
use App\Models\RentRoom\Enums\StatoAnnuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Valida i dati di un appartamento inviati dal form, per la creazione e per la modifica,
 * inclusa la composizione delle stanze e la compatibilità con gli annunci aperti.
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

            // La posizione è facoltativa, ma se c'è servono entrambe le coordinate.
            'latitudine' => ['nullable', 'required_with:longitudine', 'numeric', 'between:-90,90'],
            'longitudine' => ['nullable', 'required_with:latitudine', 'numeric', 'between:-180,180'],

            // Composizione delle stanze: almeno una stanza richiesta per ogni appartamento
            'stanze' => ['required', 'array', 'min:1'],
            'stanze.*.id' => ['nullable', 'integer'],
            'stanze.*.nome' => ['required', 'string', 'max:100'],
            'stanze.*.posti_letto' => ['required', 'integer', 'min:1', 'max:10'],
            'stanze.*.superficie' => ['nullable', 'integer', 'min:4', 'max:500'],
        ];
    }

    /**
     * Controlli aggiuntivi eseguiti dopo la validazione base (solo in fase di modifica):
     * impedisce di eliminare stanze con annunci aperti o di ridurre i posti letto
     * al di sotto degli annunci per posto letto già attivi o in approvazione.
     *
     * @return array<int, callable(Validator): void>
     */
    // TODO: c'è un modo più efficiente per fare questi controlli? Laravel offre qualcosa?
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var Appartamento|null $appartamento */
                $appartamento = $this->route('appartamento');

                // In creazione ($appartamento === null) o se ci sono già errori nei campi base, esce subito.
                if (! $appartamento || $validator->errors()->isNotEmpty()) {
                    return;
                }

                // Carica in un'unica query tutti gli annunci attivi o in approvazione dell'appartamento.
                $annunciAperti = $appartamento->annunci()
                    ->whereIn('stato', [StatoAnnuncio::Attivo, StatoAnnuncio::InApprovazione])
                    ->get(['stanza_id', 'tipologia']);

                if ($annunciAperti->isEmpty()) {
                    return;
                }

                // collect() trasforma l'array PHP $dati['stanze'] in un oggetto 
                // Illuminate\Support\Collection, che mette a disposizione metodi concatenabili
                // per manipolare insiemi di dati senza scrivere cicli foreach annidati.
                $stanzeInviate = collect($this->input('stanze', []));
                //pluck('id') estrae solo il valore della chiave 'id' da ciascuna stanza inviata dal form (es. ["5", "8", null],
                // dove null corrisponde ad una nuova riga aggiunta con "+ Aggiungi stanza").
                //filter() senza argomenti scarta tutti i valori vuoti (null, "", 0)
                $idMantenuti = $stanzeInviate->pluck('id')->filter()->map(fn ($id) => (int) $id)->all(); //all() riconverte la Collection in un array PHP

                // Verifica che nessuna stanza rimossa dal form abbia annunci aperti.
                $haAnnunciSuStanzeRimosse = $annunciAperti
                    ->whereNotNull('stanza_id')
                    ->whereNotIn('stanza_id', $idMantenuti)
                    ->isNotEmpty();

                if ($haAnnunciSuStanzeRimosse) {
                    $validator->errors()->add(
                        'stanze',
                        'Non puoi rimuovere una stanza che ha annunci attivi o in approvazione: chiudili prima.'
                    );

                    return;
                }

                // Conta gli annunci aperti per singolo posto letto raggruppati per stanza (zero query extra).
                $annunciPerStanza = $annunciAperti
                    ->where('tipologia', TipologiaAlloggio::PostoLetto)
                    ->countBy('stanza_id');

                foreach ($stanzeInviate as $datiStanza) {
                    $idStanza = (int) ($datiStanza['id'] ?? 0);
                    $occupati = $annunciPerStanza->get($idStanza, 0);

                    if ($idStanza > 0 && (int) $datiStanza['posti_letto'] < $occupati) {
                        $validator->errors()->add(
                            'stanze',
                            "La stanza \"{$datiStanza['nome']}\" ha già {$occupati} annunci attivi o in approvazione per posto letto: non puoi ridurre i posti letto al di sotto di questo numero."
                        );

                        return;
                    }
                }
            },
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
            'stanze.required' => 'Inserisci almeno una stanza per l\'appartamento.',
            'stanze.min' => 'Inserisci almeno una stanza per l\'appartamento.',
            'stanze.*.nome.required' => 'Ogni stanza deve avere un nome (es. Camera 1).',
            'stanze.*.posti_letto.required' => 'Indica i posti letto per ogni stanza.',
            'stanze.*.posti_letto.min' => 'Ogni stanza deve avere almeno 1 posto letto.',
        ];
    }
}
