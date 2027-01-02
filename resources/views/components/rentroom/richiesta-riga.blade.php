{{-- Riga di una richiesta "cerco alloggio" nella bacheca: chi cerca, titolo, descrizione, cosa cerca e da quando.
     Non c'è una pagina di dettaglio: tutto quello che l'annuncio contiene è qui.
     Il budget (prezzo_mensile) non si mostra: è un dato riservato dello studente.
     L'altezza è fissa: la descrizione si ferma a due righe e "Mostra altro" la apre.
     Una casella di controllo nascosta (con la sua etichetta cliccabile) tiene lo stato, e il CSS
     (.rr-richiesta:has(:checked)) toglie il limite delle righe. --}}
@props([
    'annuncio', // l'Annuncio, con le relazioni "autore" e "poloPreferito" già caricate
    'evidenziata' => false, //true per la richiesta indicata dal link della home: contorno e testo già aperto
])

@php
    $autore = $annuncio->autore;
    $iniziali = Str::upper(Str::substr($autore->nome, 0, 1) . Str::substr($autore->cognome, 0, 1));

    // Sotto questa lunghezza la descrizione sta quasi sempre nelle due righe: il link non servirebbe.
    // È una stima (la larghezza dipende dallo schermo): meglio un link in più di una descrizione tagliata senza link.
    $descrizioneLunga = Str::length($annuncio->descrizione) > 100;

    $quando = $annuncio->isDisponibileSubito() ? 'Da subito' : 'Dal ' . $annuncio->disponibile_dal->format('d/m/Y');
@endphp

<article id="richiesta-{{ $annuncio->id }}" @class(['rr-richiesta', 'rr-richiesta--evidenziata' => $evidenziata])>
    <div class="rr-richiesta__autore">
        <span class="rr-avatar rr-avatar--grande">{{ $iniziali }}</span>
        <span class="rr-richiesta__nome">{{ $autore->nome }} {{ $autore->cognome }}</span>
        {{-- locale('it'): il locale dell'app è l'inglese, ma il testo è in italiano ("2 giorni fa") --}}
        <span class="rr-richiesta__data">Pubblicato {{ $annuncio->created_at->locale('it')->diffForHumans() }}</span>
    </div>

    <div class="rr-richiesta__corpo">
        <h2 class="rr-richiesta__titolo">{{ $annuncio->titolo }}</h2>

        @if ($annuncio->descrizione)
            {{-- La richiesta evidenziata parte già aperta (casella spuntata): chi arriva dal link della home legge tutto --}}
            <input type="checkbox" id="espandi-{{ $annuncio->id }}" class="rr-richiesta__toggle" @checked($evidenziata)>
            <p class="rr-richiesta__testo">{{ $annuncio->descrizione }}</p>
        
            @if ($descrizioneLunga)
                <label for="espandi-{{ $annuncio->id }}" class="rr-richiesta__espandi">
                    <span class="rr-richiesta__mostra">Mostra altro</span>
                    <span class="rr-richiesta__nascondi">Mostra meno</span>
                </label>
            @endif

        @else
            <p class="rr-richiesta__testo rr-richiesta__testo--vuoto">Nessuna descrizione</p>

        @endif

        <div class="rr-richiesta__tag">
            <span class="rr-persona__cerca">
                <span>Cerca:</span>
                <span class="rr-chip rr-chip--cerca">{{ $annuncio->tipologia?->etichetta() ?? 'Qualsiasi tipologia' }}</span>
            </span>

            @if ($annuncio->poloPreferito)
                <span class="rr-chip rr-chip--polo"><i class="bx bx-map"></i> {{ $annuncio->poloPreferito->nome }}</span>
            @endif

            <span class="rr-chip">{{ $quando }}</span>
        </div>
    </div>

    <div class="rr-richiesta__azioni">
        {{-- Il modo di contattare l'autore non è ancora deciso: per ora il pulsante c'è ma è disattivato --}}
        <button type="button" class="rr-btn rr-btn--small" disabled>Contatta</button>
    </div>
</article>