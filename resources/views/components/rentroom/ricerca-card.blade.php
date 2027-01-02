{{-- Card di un annuncio "cerco alloggio" (per la home del proprietario): chi cerca e cosa cerca. 
     Non è l'intera richiesta: la descrizione si ferma a tre righe ed il link porta alla bacheca, dove la richiesta
     compare evidenziata ed aperta. Il budget non si mostra: è un dato riservato dello studente. --}}
@props([
    'annuncio', // l'Annuncio, con le relazioni "autore" e "poloPreferito" già caricate
])

@php
    $autore = $annuncio->autore;
    $iniziali = Str::upper(Str::substr($autore->nome, 0, 1).Str::substr($autore->cognome, 0, 1));
    $quando = $annuncio->isDisponibileSubito() ? 'Da subito' : 'Dal ' . $annuncio->disponibile_dal->format('d/m/Y');
@endphp

<article class="rr-card rr-card--persona">
    <div class="rr-persona__intestazione">
        <span class="rr-avatar rr-avatar--grande">{{ $iniziali }}</span>

        <div class="rr-persona__chi">
            <h3 class="rr-persona__nome">{{ $autore->nome }} {{ $autore->cognome }}</h3>
            <div class="rr-persona__cerca">
                <span>Cerca:</span>
                <span class="rr-chip rr-chip--cerca">{{ $annuncio->tipologia?->etichetta() ?? 'Qualsiasi tipologia' }}</span>
            </div>
        </div>
    </div>

    <h4 class="rr-persona__titolo">{{ $annuncio->titolo }}</h4>

    @if ($annuncio->descrizione)
        <p class="rr-card__quote">{{ $annuncio->descrizione }}</p>
    @else
        <p class="rr-richiesta__testo rr-richiesta__testo--vuoto">Nessuna descrizione</p>
    @endif

    <div class="rr-persona__tag">
        @if ($annuncio->poloPreferito)
            <span class="rr-chip rr-chip--polo"><i class="bx bx-map"></i> {{ $annuncio->poloPreferito->nome }}</span>
        @endif
        <span class="rr-chip">{{ $quando }}</span>
    </div>

    {{-- "evidenzia" serve al controller per calcolare la pagina; l'ancora fa scorrere fino alla riga --}}
    <a class="rr-persona__link"
       href="{{ route('rentroom.richieste.index', ['evidenzia' => $annuncio->id]) }}#richiesta-{{ $annuncio->id }}">
        Visualizza nella bacheca
    </a>
</article>