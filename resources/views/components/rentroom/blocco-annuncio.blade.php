{{-- Al posto di un form di pubblicazione: non si può pubblicare finché ci sono annunci aperti che occupano
     ogni scelta. Dice perché e porta agli annunci, che in "I miei annunci" si trovano evidenziati.
     Gli annunci di altre persone (per il proprietario, quelli degli studenti) non hanno una pagina da aprire:
     si nominano soltanto. --}}
@props([
    'blocco', // ['messaggio' => string, 'annunci' => [['id' => int, 'titolo' => string], ...]]
])

<div class="rr-form rr-blocco">
    <p><strong>{{ $blocco['messaggio'] }}</strong></p>
    <p class="rr-form__intro">
        {{ count($blocco['annunci']) > 1
            ? 'Per pubblicarne un altro, chiudi prima gli annunci qui sotto.'
            : "Per pubblicarne un altro, chiudi prima l'annuncio già aperto." }}
    </p>

    @foreach ($blocco['annunci'] as $annuncio)
        @unless ($annuncio['proprio'] ?? true)
            <p class="rr-row__meta">Annuncio «{{ $annuncio['titolo'] }}» di {{ $annuncio['autore'] ?: 'un altro utente' }}.</p>
        @endunless
    @endforeach

    <div class="rr-form__actions">
        @foreach ($blocco['annunci'] as $annuncio)
            @if ($annuncio['proprio'] ?? true)
                <a href="{{ route('rentroom.annunci.miei', ['evidenzia' => $annuncio['id']]) }}#annuncio-{{ $annuncio['id'] }}"
                   class="rr-btn rr-btn--primary">
                    Vai al mio annuncio «{{ $annuncio['titolo'] }}»
                </a>
            @endif
        @endforeach
        <a href="{{ route('rentroom.home') }}" class="rr-btn">Torna alla home</a>
    </div>
</div>
