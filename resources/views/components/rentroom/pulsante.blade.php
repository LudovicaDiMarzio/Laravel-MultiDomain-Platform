{{-- Pulsante del modulo RentRoom. Se la rotta esiste è un link; se la pagina non è ancora stata
     creata il pulsante resta visibile ma non cliccabile. --}}
@props([
    'route', // nome della rotta di destinazione (es. 'rentroom.annunci.create')
])

@if (Route::has($route))
    <a href="{{ route($route) }}" {{ $attributes->class(['rr-btn']) }}>{{ $slot }}</a>
@else
    <span {{ $attributes->class(['rr-btn', 'rr-btn--disabled']) }} aria-disabled="true" title="In arrivo">{{ $slot }}</span>
@endif