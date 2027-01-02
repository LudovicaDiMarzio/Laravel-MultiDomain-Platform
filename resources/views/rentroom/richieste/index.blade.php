@extends('rentroom.layouts.layout')

@section('title', 'Richieste degli studenti | RentRoom')

@section('content')

    {{-- Stessa struttura del catalogo. Qui non c'è la barra di ricerca (c'è un solo filtro, nella colonna):
         lo slot "ricerca" contiene solo il titolo. --}}
    <x-rentroom.catalogo-layout :action="route('rentroom.richieste.index')" :sort="$filtri['sort']">

        <x-slot:ricerca>
            <h1 class="rr-catalogo__titolo">Richieste degli studenti</h1>
            <p class="rr-search__hint">Chi sta cercando casa a L'Aquila e che tipo di alloggio vorrebbe.</p>
        </x-slot:ricerca>

        <x-slot:filtri>
            <x-rentroom.filtri-richieste :valori="$filtri" />
        </x-slot:filtri>

        <x-slot:barra>
            <x-rentroom.barra-elenco
                :totale="$richieste->total()"
                singolare="richiesta"
                plurale="richieste"
                :opzioni="$etichetteOrdine"
                :attuale="$ordine" />
        </x-slot:barra>

        @if ($richieste->isEmpty())
            <div class="rr-catalogo__vuoto">
                <p class="rr-empty">Nessuna richiesta corrisponde ai filtri scelti.</p>
                <a href="{{ route('rentroom.richieste.index') }}" class="rr-btn rr-btn--small">Azzera filtri</a>
            </div>
        @else
            <div class="rr-richieste">
                @foreach ($richieste as $richiesta)
                    <x-rentroom.richiesta-riga :annuncio="$richiesta" :evidenziata="$richiesta->id === $evidenziataId" />
                @endforeach
            </div>

            {{ $richieste->links('rentroom.paginazione') }}
        @endif

    </x-rentroom.catalogo-layout>

@endsection
