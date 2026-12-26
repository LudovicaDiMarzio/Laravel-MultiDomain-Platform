<?php

/**
 * Testi del modulo RentRoom. La sezione "violazioni" contiene un testo per ogni caso di
 * App\Services\RentRoom\CodiceViolazione (la chiave è il valore dell'enum). Ogni testo descrive il
 * fatto, senza dire cosa fare: l'invito lo aggiunge chi mostra il messaggio.
 */
return [

    'violazioni' => [

        // D: disponibilità dell'alloggio
        'appartamento_gia_offerto' => "L'appartamento è già offerto per intero.",
        'appartamento_non_libero' => "Per offrire l'intero appartamento non devono esserci altri annunci attivi sullo stesso appartamento.",
        'stanza_non_libera' => 'Questa stanza ha già un annuncio attivo (per la stanza intera o per un suo posto letto).',
        'stanza_gia_offerta' => 'Questa stanza è già offerta per intero.',
        'posti_letto_esauriti' => 'Tutti i :posti posti letto di questa stanza hanno già un annuncio attivo.',

        // A: limiti dell'autore
        'cercasi_gia_aperto' => 'Hai già un annuncio Cercasi aperto.',
        'subentro_gia_aperto' => 'Hai già un annuncio di subentro aperto.',
        'tipi_incompatibili' => 'Non puoi avere insieme un annuncio «:tipo» e uno «:altro».',
        'altro_appartamento' => 'Hai già un annuncio aperto per un altro appartamento: si vive in un solo alloggio.',
        'autore_stanza_occupata' => 'Hai già un annuncio aperto per questa stanza.',
        'autore_stanza_gia_intera' => 'Stai già offrendo questa stanza per intero.',
        'autore_posti_esauriti' => 'Hai già pubblicato un annuncio per ognuno dei :posti posti letto di questa stanza.',

        // C: coerenza del singolo annuncio
        'tipologia_non_ammessa' => 'Questo tipo di annuncio non può riguardare «:tipologia».',
        'stanza_mancante' => 'Scegli la stanza.',
        'stanza_non_dell_appartamento' => "La stanza scelta non appartiene all'appartamento.",
        'posto_letto_in_stanza_singola' => 'Un posto letto si offre in una stanza con almeno 2 posti letto: «:stanza» va offerta come stanza intera.',
        'appartamento_non_del_proprietario' => 'L\'appartamento scelto non è tuo.',
        'coinquilini_nessun_posto_libero' => "L'appartamento ha :totali posti letto in tutto: con :presenti persone già presenti non c'è nessun posto libero da offrire.",
        'coinquilini_oltre_capienza' => "Non possono esserci più di :totali persone: sono i posti letto dell'appartamento.",

        // P: ciclo di vita
        'stato_cambiato' => "L'annuncio è cambiato nel frattempo: ricarica la pagina e riprova.",

        // I: integrità dell'appartamento
        'appartamento_con_annunci_aperti' => "L'appartamento ha annunci attivi o in approvazione: non si può eliminare.",
        'stanza_con_annunci_aperti' => 'La stanza «:stanza» ha annunci attivi o in approvazione: non si può rimuovere.',
        'posti_letto_sotto_annunci' => 'La stanza «:stanza» ha :annunci annunci per posto letto aperti: non puoi scendere sotto :minimo posti letto.',
    ],

    /**
     * Testi dei form guidati (ScelteAlloggio): non sono violazioni di una regola, ma riepiloghi 
     * quando una scelta è bloccata in tutte le stanza insieme.
     */
    'scelte' => [
        'tutte_le_stanze_occupate' => 'Tutte le stanze hanno già un annuncio attivo.',
        'nessun_posto_letto' => 'In nessuna stanza si può offrire un posto letto.',
    ],

    /**
     * Inviti da aggiungere ad un messaggio, quando chi lo mostra sa cosa può fare l'utente.
     */
    'inviti' => [
        'chiudi_annunci' => 'Chiudi prima gli annunci in conflitto.',
    ],
];
