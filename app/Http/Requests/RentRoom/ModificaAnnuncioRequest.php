<?php

namespace App\Http\Requests\RentRoom;

use App\Models\RentRoom\Annuncio;
use App\Models\RentRoom\Enums\TipologiaAlloggio;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Valida la modifica di un annuncio già pubblicato. Vale per tutti i tipi: i campi che si possono modificare
 * li decide il tipo (TipoAnnuncio::campiModificabili()), e qui si riusano i formati e i messaggi della parte
 * comune delle Request di pubblicazione (AnnuncioRequest).
 *
 * Quello che non è modificabile non ha una regola: Laravel scarta i campi senza regola da validated(), quindi
 * non arriva mai al database, anche se qualcuno lo aggiunge al form dal browser.
 *
 * Nessuna regola di business: tipo, appartamento, stanza e persone presenti non cambiano, e quindi la
 * coesistenza con gli altri annunci e la coerenza dei dati restano quelle già verificate alla pubblicazione.
 */
class ModificaAnnuncioRequest extends AnnuncioRequest
{
    /**
     * L'annuncio da modificare, già letto da Laravel dal parametro della rotta {annuncio}.
     *
     * @return Annuncio
     */
    public function annuncio(): Annuncio
    {
        return $this->route('annuncio');
    }

    /**
     * Le regole dei soli campi modificabili per il tipo dell'annuncio.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $regole = $this->campiComuni() + $this->campiAlloggio() + [
            'tipologia' => ['nullable', Rule::enum(TipologiaAlloggio::class)],
            'polo_preferito_id' => ['nullable', 'integer', Rule::exists('rentroom.poli_universitari', 'id')],
        ];

        // La data di disponibilità non può essere nel passato, ma una data già salvata e rimasta uguale sì:
        // altrimenti non si potrebbe correggere il titolo di un annuncio la cui data è nel frattempo passata.
        if ($this->input('disponibile_dal') === $this->annuncio()->disponibile_dal?->toDateString()) {
            $regole['disponibile_dal'] = array_values(array_diff($regole['disponibile_dal'], ['after_or_equal:today']));
        }

        return Arr::only($regole, $this->annuncio()->tipo->campiModificabili());
    }

    /**
     * Messaggi di errore: quelli comuni più quelli dei campi che solo la modifica del Cercasi usa.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return parent::messages() + [
            'tipologia.enum' => 'Scegli un tipo di alloggio valido.',
            'polo_preferito_id.exists' => 'Il polo scelto non è valido.',
        ];
    }
}