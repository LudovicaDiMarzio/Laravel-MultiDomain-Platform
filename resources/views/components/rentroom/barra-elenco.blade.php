{{-- Barra sopra i risultati: quanti sono e come ordinarli.
     I criteri sono link (nessun JavaScript): ognuno ricarica la pagina con ?sort=... mantenendo i filtri attuali.
     Una voce che non si può usare (es. "Più vicini al polo" senza un polo scelto) resta visibile ma
     disattivata, con la spiegazione sotto la barra. --}}
@props([
    'totale',                 // numero di risultati trovati
    'singolare' => 'annuncio', // come si chiama un risultato, nel conteggio ("1 annuncio")
    'plurale' => 'annunci',   // e più risultati ("12 annunci")
    'opzioni',                // chiave => testo dei criteri di ordinamento
    'attuale',                // chiave del criterio in uso
    'nonDisponibili' => [],   // chiave => motivo, per i criteri non utilizzabili ora
])

<div class="rr-barra">
    <p class="rr-barra__totale">{{ $totale }} {{ $totale === 1 ? $singolare : $plurale }}</p>

    <nav class="rr-ordina" aria-label="Ordinamento">
        <span class="rr-ordina__etichetta">Ordina per:</span>

        @foreach ($opzioni as $chiave => $testo)
            @if (isset($nonDisponibili[$chiave]))
                <span class="rr-ordina__voce rr-ordina__voce--disattiva" aria-disabled="true">{{ $testo }}</span>
            @else
                {{-- page => null: cambiando ordine si riparte dalla prima pagina --}}
                <a href="{{ request()->fullUrlWithQuery(['sort' => $chiave, 'page' => null]) }}"
                   @class(['rr-ordina__voce', 'rr-ordina__voce--attiva' => $chiave === $attuale])
                   @if ($chiave === $attuale) aria-current="true" @endif>{{ $testo }}</a>
            @endif
        @endforeach
    </nav>
</div>

@foreach ($nonDisponibili as $motivo)
    <p class="rr-barra__nota">{{ $motivo }}</p>
@endforeach
