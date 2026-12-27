{{-- Card di un annuncio che offre un alloggio (offerta, coinquilino, subentro).
     Per ora non è cliccabile: il dettaglio arriverà. L'immagine per ora è un segnaposto. --}}
@props([
    'annuncio', // l'Annuncio, con la relazione "appartamento.stanze" già caricata
])

@use('App\Models\RentRoom\Enums\TipoAnnuncio')
@use('App\Models\RentRoom\Enums\TipologiaAlloggio')

@php
    $appartamento = $annuncio->appartamento;
    $luogo = collect([$appartamento?->citta, $appartamento?->zona])->filter()->implode(' - ');
    $coinquilini = $annuncio->coinquilini_presenti;
@endphp

<article class="rr-card">
    <div class="rr-card__media">
        <i class="bx bx-building-house"></i>

        {{-- Etichetta in alto a sinistra: solo per i tipi diversi dalla semplice offerta --}}
        @if ($annuncio->tipo !== TipoAnnuncio::OffertaAlloggio)
            <span class="rr-card__tag">{{ $annuncio->tipo->etichetta() }}</span>
        @endif

        {{-- Tipologia in alto a destra --}}
        @if ($annuncio->tipologia)
            <span class="rr-card__badge">{{ $annuncio->tipologia->etichetta() }}</span>
        @endif
    </div>

    <div class="rr-card__body">
        <h3 class="rr-card__place">{{ $luogo ?: "L'Aquila" }}</h3>

        <p class="rr-card__meta">
            <x-rentroom.disponibilita-annuncio :annuncio="$annuncio" />
        </p>

        {{-- Appartamento intero: la composizione viene dall'appartamento, non dall'annuncio --}}
        @if ($annuncio->tipologia === TipologiaAlloggio::AppartamentoIntero && $appartamento)
            @php
                $numStanze = $appartamento->stanze->count();
                $numPosti = $appartamento->stanze->sum('posti_letto');
            @endphp
            <p class="rr-card__meta">
                {{ $numStanze }} {{ $numStanze == 1 ? 'stanza' : 'stanze' }}
                · {{ $numPosti }} {{ $numPosti == 1 ? 'posto letto' : 'posti letto' }}
            </p>
        @endif

        @if ($coinquilini)
            <p class="rr-card__meta">
                {{ $coinquilini }} {{ $coinquilini === 1 ? 'coinquilino presente' : 'coinquilini presenti' }}
            </p>
        @endif

        @if ($annuncio->prezzo_mensile !== null)
            <p class="rr-card__price">
                € {{ number_format($annuncio->prezzo_mensile, 0, ',', '.') }} <small>/ mese</small>
                @if ($annuncio->spese_incluse !== null)
                    <span @class(['rr-card__note', 'rr-card__note--no' => ! $annuncio->spese_incluse])>
                        {{ $annuncio->spese_incluse ? 'spese incluse' : 'spese NON incluse' }}
                    </span>
                @endif
            </p>
        @endif
    </div>
</article>