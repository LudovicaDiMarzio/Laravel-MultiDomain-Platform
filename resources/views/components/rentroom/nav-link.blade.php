{{-- Voce di menu del modulo RentRoom. Se la rotta esiste è un link; se la pagina non è ancora
     stata creata la voce resta visibile ma non cliccabile, e diventa un link da sola appena
     si aggiunge la rotta con quel nome. --}}
@props([
    'route',        // nome della rotta di destinazione (es. 'rentroom.salvati')
    'icon' => null, // classe boxicons dell'icona, facoltativa (es. 'bx bx-bell')
])

@if (Route::has($route))
    <a href="{{ route($route) }}"
       {{ $attributes->class(['rr-nav-link', 'rr-nav-link--active' => request()->routeIs($route)]) }}>
        @if ($icon)<i class="{{ $icon }}"></i>@endif
        <span class="rr-nav-link__text">{{ $slot }}</span>
    </a>
@else
    <span {{ $attributes->class(['rr-nav-link', 'rr-nav-link--disabled']) }}
          aria-disabled="true" title="In arrivo">
        @if ($icon)<i class="{{ $icon }}"></i>@endif
        <span class="rr-nav-link__text">{{ $slot }}</span>
    </span>
@endif