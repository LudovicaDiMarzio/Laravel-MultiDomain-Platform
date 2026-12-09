{{-- Card di un annuncio "cerco alloggio" (per la home del proprietario): chi cerca e cosa cerca. --}}
@props([
    'annuncio', // l'Annuncio, con la relazione "autore" già caricata
])

@php
    $autore = $annuncio->autore;
    $iniziali = Str::upper(Str::substr($autore->nome, 0, 1).Str::substr($autore->cognome, 0, 1));
    $testo = $annuncio->descrizione ?: $annuncio->titolo;
@endphp

<article class="rr-card rr-card--persona">
    <span class="rr-avatar rr-avatar--grande">{{ $iniziali }}</span>

    <h3 class="rr-card__place">{{ $autore->nome }} {{ $autore->cognome }}</h3>
    <p class="rr-card__quote">“{{ Str::limit($testo, 110) }}”</p>

    <p class="rr-card__meta">
        @if ($annuncio->tipologia){{ $annuncio->tipologia->etichetta() }} · @endif
        @if ($annuncio->prezzo_mensile !== null)fino a € {{ number_format($annuncio->prezzo_mensile, 0, ',', '.') }} / mese @endif
    </p>
</article>