{{-- Etichetta dello stato di un annuncio ("Attivo", "In approvazione", "Scaduto"...). La usano la riga di
     "I miei annunci" e la pagina di dettaglio, così il testo e il colore sono gli stessi ovunque. --}}
@props([
    'annuncio', // l'Annuncio
])

@use('App\Models\RentRoom\Enums\StatoAnnuncio')

@php
    // "Scaduto" non è uno stato: è un annuncio ancora in corso (attivo o in approvazione) con la data di
    // scadenza passata. Uno chiuso o rifiutato resta tale anche con la data passata.
    $scaduto = $annuncio->isInCorso() && $annuncio->isScaduto();

    // Il nome dello stato diventa la variante di colore: "in_approvazione" -> rr-status--in-approvazione
    $classe = $scaduto ? 'scaduto' : str_replace('_', '-', $annuncio->stato->value);

    // Per un annuncio in approvazione la scadenza è il termine entro cui il proprietario deve rispondere.
    $etichetta = match (true) {
        $scaduto && $annuncio->stato === StatoAnnuncio::InApprovazione => 'Richiesta scaduta',
        $scaduto => 'Scaduto',
        default => $annuncio->stato->etichetta(),
    };
@endphp

<span class="rr-status rr-status--{{ $classe }}">{{ $etichetta }}</span>
