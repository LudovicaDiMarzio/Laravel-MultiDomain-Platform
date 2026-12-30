{{-- Numeri di pagina dei risultati, con lo stile del modulo (la vista predefinita di Laravel usa Tailwind).
     Si usa con $annunci->links('rentroom.paginazione'). Laravel passa $paginator ed $elements:
     $elements contiene i numeri di pagina (con il loro indirizzo) e i "..." tra un gruppo e l'altro. --}}
@if ($paginator->hasPages())
    <nav class="rr-paginazione" role="navigation" aria-label="Pagine dei risultati">

        @if ($paginator->onFirstPage())
            <span aria-disabled="true">‹ Precedente</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Precedente</a>
        @endif

        @foreach ($elements as $elemento)
            @if (is_string($elemento))
                <span aria-disabled="true">{{ $elemento }}</span>
            @endif

            @if (is_array($elemento))
                @foreach ($elemento as $pagina => $url)
                    @if ($pagina == $paginator->currentPage())
                        <span aria-current="page">{{ $pagina }}</span>
                    @else
                        <a href="{{ $url }}">{{ $pagina }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Successiva ›</a>
        @else
            <span aria-disabled="true">Successiva ›</span>
        @endif

    </nav>
@endif
