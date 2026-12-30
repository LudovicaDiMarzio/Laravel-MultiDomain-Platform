{{-- Struttura di una pagina di ricerca (catalogo degli alloggi, e più avanti bacheca delle richieste):
     in alto la barra di ricerca, a sinistra la colonna dei filtri, a destra i risultati.
     È un unico form GET: la barra di ricerca e la colonna dei filtri stanno dentro lo stesso form,
     così un solo invio (con il tasto della lente o con "Applica filtri") porta tutti i valori nell'indirizzo.
     Lo slot predefinito contiene i risultati. --}}
@props([
    'action', // indirizzo a cui si inviano i filtri (la pagina stessa)
])

<form method="GET" action="{{ $action }}" class="rr-catalogo">
    <div class="rr-catalogo__ricerca">
        {{ $ricerca }}
    </div>

    {{-- details/summary: su schermi piccoli i filtri si possono chiudere con un tocco, senza JavaScript.
         L'attributo open li tiene aperti; su schermi larghi il titolo "Filtri" è nascosto dal CSS. --}}
    <details class="rr-filtri" open>
        <summary>Filtri</summary>
        {{ $filtri }}
    </details>

    <section class="rr-catalogo__risultati">
        {{ $barra }}
        {{ $slot }}
    </section>
</form>
