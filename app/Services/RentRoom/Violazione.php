<?php

namespace App\Services\RentRoom;

use Illuminate\Support\Collection;

/**
 * Oggetto-valore. 
 * Una regola di business violata, restituita dalle classi di regole al posto di un testo.
 * Contiene cosa è stato violato (codice), gli annunci coinvolti e qualche parametro per il messaggio.
 * Il testo si ottiene solo quando serve, con messaggio(): le regole non lo chiamano mai.
 */
final class Violazione // final perché non è pensata per essere ereditata e estesa da altre classi. Si tratta di un semplice contenitore di dati.
{
    /**
     * Gli annunci che causano la violazione (vuoto per le regole sul singolo annuncio).
     * readonly perché la proprietà si assegna una volta sola nel costruttore e non può essere modificata (una violazione
     * è un fatto già accaduto, non si può cambiare il codice dopo che la regola l'ha prodotta).
     * Grazie a readonly è sicuro rendere la proprietà public, in modo che chi usa la violazione può leggere
     * direttamente $violazione->annunci senza metodi come getAnnunci()
     *
     * @var Collection
     */
    public readonly Collection $annunci;

    /**
     * @param  CodiceViolazione  $codice  la regola violata
     * @param  Collection|null  $annunci  gli annunci coinvolti (altri annunci in conflitto)
     * @param  array<string, scalar|null>  $parametri  valori da inserire nel testo (es. ['posti' => 3])
     */
    public function __construct(
        public readonly CodiceViolazione $codice,
        ?Collection $annunci = null,
        public readonly array $parametri = [],
    ) {
        $this->annunci = $annunci ?? new Collection();
    }

    /**
     * Il testo della violazione, dal file lang/it/rentroom.php. Descrive solo il fatto: l'invito a
     * fare qualcosa (es. "chiudi l'altro annuncio") lo aggiunge chi lo mostra, in base al contesto.
     *
     * I testi che contengono un numero possono avere due forme (singolare e plurale, vedi la sintassi di 
     * trans_choice() nella documentazione di Laravel): la scelta si fa con il parametro "count". Se manca,
     * o, se il testo ha una sola forma, il risultato è identico a trans().
     *  
     * Si indica la lingua perché il modulo è in italiano mentre l'applicazione è configurata in inglese.
     *
     * @return string
     */
    public function messaggio(): string
    {
        return trans_choice(
            'rentroom.violazioni.' . $this->codice->value, 
            (int) ($this->parametri['count'] ?? 1),
            $this->parametri, 
            'it'
        );
    }

    /**
     * Il testo della violazione seguito, quando ci sono annunci coinvolti, dall'invito a chiuderli.
     * Per le violazioni che non dipendono da altri annunci (es. un campo incoerente) è uguale a messaggio().
     * 
     * @return string
     */
    public function messaggioConInvito(): string
    {
        if ($this->annunci->isEmpty()) {
            return $this->messaggio();
        }

        return $this->messaggio() . ' ' . trans('rentroom.inviti.chiudi_annunci', [], 'it');
    }

    /**
     * La violazione nel formato degli errori di validazione di Laravel: [campo => testo].
     * Il campo è quello del form a cui la regola si riferisce (così il testo compare sotto quel campo,
     * come gli altri errori); se la regola riguarda altri annunci e non un campo, la chiave è "annuncio"
     * e il testo compare nel banner in alto, con l'invito a chiudere gli annunci in conflitto.
     *
     * Uso: back()->withInput()->withErrors($e->violazione->errori())
     *
     * @return array<string, string>
     */
    public function errori(): array
    {
        return [$this->codice->campo() ?? 'annuncio' => $this->messaggioConInvito()];
    }
}
