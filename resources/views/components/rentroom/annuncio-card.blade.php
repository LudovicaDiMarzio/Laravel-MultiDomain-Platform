{{-- Card di un annuncio che offre un alloggio (offerta, coinquilino, subentro): la stessa nella home e nel catalogo.
     È cliccabile: il link del titolo si estende su tutta la card (vedi .rr-card__link in styleComponenti.css). 
     L'immagine per ora è un segnaposto. --}}
@props([
    'annuncio', // l'Annuncio, con la relazione "appartamento.stanze" già caricata
    'poli' => null, // tutti i poli (facoltativo): se c'è, la card mostra la distanza dal polo vicino
    'poloScelto' => null, // il polo scelto dall'utente (facoltativo): la distanza si riferisce a quello
])

@use('App\Models\RentRoom\Enums\TipologiaAlloggio')

@php
    $appartamento = $annuncio->appartamento;
    $luogo = collect([$appartamento?->citta, $appartamento?->zona])->filter()->implode(' - ');
    $coinquilini = $annuncio->coinquilini_presenti;

    // Non tutti gli appartamenti sono vicini ad un polo: se nessuno è entro il raggio, $vicinanza è null
    // e la riga non compare. Nella home non si passano i poli, quindi non compare mai.
    $vicinanza = ($poli && $appartamento) ? $appartamento->poloVicino($poli, $poloScelto) : null;
@endphp

<article class="rr-card">
    <div class="rr-card__media">
        <i class="bx bx-building-house"></i>

        {{-- Tipo di annuncio in alto a sinistra: sempre visibile, perché nel catalogo i tipi sono mescolati --}}
        <span class="rr-card__tag">{{ $annuncio->tipo->etichetta() }}</span>

        {{-- Tipologia in alto a destra --}}
        @if ($annuncio->tipologia)
            <span class="rr-card__badge">{{ $annuncio->tipologia->etichetta() }}</span>
        @endif
    </div>

    <div class="rr-card__body">
        <h3 class="rr-card__title">
            <a href="{{ route('rentroom.annunci.show', $annuncio) }}" class="rr-card__link">
                {{ $annuncio->titolo }}
            </a>
        </h3>

        <p class="rr-card__place">{{ $luogo ?: "L'Aquila" }}</p>

        @if ($vicinanza)
            <p class="rr-card__vicino">
                <i class="bx bx-map"></i>
                a {{ number_format($vicinanza['km'], 1, ',', '.') }} km dal {{ $vicinanza['polo']->nome }}
            </p>
        @endif
        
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