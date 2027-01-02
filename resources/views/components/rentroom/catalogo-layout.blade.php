{{-- Struttura di una pagina di ricerca (catalogo degli alloggi, e più avanti bacheca delle richieste):
     in alto la barra di ricerca, a sinistra la colonna dei filtri, a destra i risultati.
     È un unico form GET: la barra di ricerca e la colonna dei filtri stanno dentro lo stesso form,
     così un solo invio (con il tasto della lente o con "Applica filtri") porta tutti i valori nell'indirizzo.
     Lo slot predefinito contiene i risultati. 
     Il layout si occupa anche di ciò che hanno in comune le colonne dei filtri di tutte le pagine: il campo che 
     conserva l'ordinamento ed i pulsanti "Applica filtri" / "Azzera filtri". Lo slot "filtri" contiene solo le sezioni. --}}
@props([
    'action', // indirizzo a cui si inviano i filtri (la pagina stessa)
    'sort' => null, // ordinamento scelto dall'utente (null se non ne ha scelto uno): si mantiene quando si cambiano i filtri
])

<form method="GET" action="{{ $action }}" class="rr-catalogo">
    <div class="rr-catalogo__ricerca">
        {{ $ricerca }}
    </div>

    {{-- details/summary: su schermi piccoli i filtri si possono chiudere con un tocco, senza JavaScript.
         L'attributo open li tiene aperti; su schermi larghi il titolo "Filtri" è nascosto dal CSS. --}}
    <details class="rr-filtri" open>
        <summary>Filtri</summary>

        {{-- Se l'utente non ha scelto un ordinamento non si invia nulla: resta quello predefinito della pagina --}}
        @if ($sort)
            <input type="hidden" name="sort" value="{{ $sort }}">
        @endif

        {{ $filtri }}

        <div class="rr-filtri__azioni">
            <button type="submit" class="rr-btn rr-btn--primary rr-btn--small">Applica filtri</button>
            <a href="{{ $action }}" class="rr-btn rr-btn--small">Azzera filtri</a>
        </div>
        
    </details>

    <section class="rr-catalogo__risultati">
        {{ $barra }}
        {{ $slot }}
    </section>
</form>
