{{-- Campo "Posizione sulla mappa" del form dell'appartamento: una mappa su cui mettere il segnaposto.
     Invia latitudine e longitudine con due campi nascosti, che compila resources/js/rentroom/mappa.js
     (lo carica layout.js quando trova [data-mappa-selezione]). --}}
@props([
    'latitudine' => null,  // posizione già salvata (modifica), altrimenti null
    'longitudine' => null,
])

@php
    // Dopo un errore di validazione il form torna con old(): si ripristina il segnaposto che l'utente aveva scelto.
    $lat = old('latitudine', $latitudine);
    $lng = old('longitudine', $longitudine);
    $haPosizione = filled($lat) && filled($lng);

    // Le due coordinate falliscono insieme: si mostra un solo messaggio.
    $errore = $errors->first('latitudine') ?: $errors->first('longitudine');
@endphp

<div class="rr-campo-mappa" data-mappa-selezione>
    <span class="rr-campo-mappa__titolo" id="posizione-titolo">
        Posizione sulla mappa <span class="rr-field__req">*</span>
    </span>
    <small class="rr-field__hint" id="posizione-aiuto">
        Clicca sulla mappa nel punto in cui si trova l'appartamento e, se serve, trascina il segnaposto per correggerlo.
        Con la tastiera: sposta la mappa con le frecce e premi Invio per indicare il punto al centro.
    </small>

    {{-- L'area della mappa la riempie Leaflet; le stesse etichette servono ai lettori di schermo --}}
    <div class="rr-mappa" data-mappa-area role="group"
         aria-labelledby="posizione-titolo" aria-describedby="posizione-aiuto"></div>

    <input type="hidden" name="latitudine" value="{{ $lat }}" data-mappa-lat>
    <input type="hidden" name="longitudine" value="{{ $lng }}" data-mappa-lng>

    {{-- Riepilogo della scelta: lo aggiorna mappa.js ad ogni segnaposto e lo annuncia ai lettori di schermo --}}
    <p class="rr-campo-mappa__stato" data-mappa-stato aria-live="polite">
        @if ($haPosizione)
            Posizione scelta: {{ number_format((float) $lat, 5, '.', '') }}, {{ number_format((float) $lng, 5, '.', '') }}
        @else
            Nessuna posizione scelta.
        @endif
    </p>

    @if ($errore)
        <small class="rr-field__error">{{ $errore }}</small>
    @endif

    {{-- <noscript> è un elemento HTML il cui contenuto compare solo se nel browser JavaScript è disattivato o 
        non può girare. Quando js funziona, il blocco non viene mostrato. Serve perché la mappa ed il segnaposto
        esistono solo grazie a mappa.js; senza js la mappa non compare (resta un riquadro vuoto ed i due campi nascosti
        non vengono mai compilati). Mostriamo un messaggio per far capire il problema all'utente. --}}
    <noscript>
        <small class="rr-field__error">Per scegliere la posizione serve JavaScript.</small>
    </noscript>
</div>
