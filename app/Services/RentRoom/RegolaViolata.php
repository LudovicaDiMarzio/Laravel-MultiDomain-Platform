<?php

namespace App\Services\RentRoom;

use RuntimeException;

/**
 * Eccezione lanciata da PubblicazioneAnnunci quando un'operazione viola una regola di business.
 * Si tratta di un messaggio di errore che può trasportare una Violazione; serve a fermare un'operazione
 * a metà ed a fare arrivare al controller quale regola è stata violata.
 * 
 * Si usa un'eccezione e non un valore di ritorno, perché le operazioni girano dentro una transazione:
 * lanciandola, Laravel annulla la transazione da solo. Il controller la intercetta e mostra il messaggio.
 */
final class RegolaViolata extends RuntimeException
{
    /**
     * @param Violazione $violazione la regola violata, con gli annunci coinvolti
     */
    public function __construct(public readonly Violazione $violazione) // scrittura abbreviata (constructor property promotion): dichiaro proprietà e parametro nello stesso punto e PHP fa l'assegnazione.
    {
        parent::__construct($violazione->messaggio());
    }
}