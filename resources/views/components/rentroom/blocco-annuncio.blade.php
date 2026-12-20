{{-- Al posto di un form di pubblicazione: lo studente non può pubblicare finché ha un annuncio aperto.
     Dice perché e porta all'annuncio, che in "I miei annunci" si trova evidenziato. --}}
@props([
    'blocco', // ['messaggio' => string, 'annunci' => [['id' => int, 'titolo' => string], ...]]
])

<div class="rr-form rr-blocco">
    <p><strong>{{ $blocco['messaggio'] }}</strong></p>
    <p class="rr-form__intro">Per pubblicarne un altro, chiudi prima l'annuncio già aperto.</p>

    <div class="rr-form__actions">
        @foreach ($blocco['annunci'] as $annuncio)
            <a href="{{ route('rentroom.annunci.miei', ['evidenzia' => $annuncio['id']]) }}#annuncio-{{ $annuncio['id'] }}"
               class="rr-btn rr-btn--primary">
                Vai al mio annuncio «{{ $annuncio['titolo'] }}»
            </a>
        @endforeach
        <a href="{{ route('rentroom.home') }}" class="rr-btn">Torna alla home</a>
    </div>
</div>
