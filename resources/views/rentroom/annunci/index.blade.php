@extends('rentroom.layouts.layout')

@use('App\Models\RentRoom\PoloUniversitario')

@section('title', 'Alloggi disponibili | RentRoom')

@section('content')

    <x-rentroom.catalogo-layout :action="route('rentroom.annunci.index')" :sort="$filtri['sort'] ?? null">

        {{-- Barra di ricerca (la stessa della home), con i valori già scelti --}}
        <x-slot:ricerca>
            <h1 class="rr-catalogo__titolo">Alloggi disponibili</h1>

            <x-rentroom.search-bar :poli="$poli" :zone="$zone" :valori="$filtri" incorporata senza-prezzo />

            {{-- Il raggio viene da PoloUniversitario::RAGGIO_VICINANZA_KM: se cambia, cambia anche questo testo --}}
            <p class="rr-search__hint">
                Se scegli un polo universitario vedi gli alloggi entro
                {{ PoloUniversitario::RAGGIO_VICINANZA_KM }} km in linea d'aria.
            </p>
        </x-slot:ricerca>

        <x-slot:filtri>
            <x-rentroom.filtri-catalogo :valori="$filtri" />
        </x-slot:filtri>

        <x-slot:barra>
            <x-rentroom.barra-elenco
                :totale="$annunci->total()"
                :opzioni="$etichetteOrdine"
                :attuale="$ordine"
                :non-disponibili="$ordiniNonDisponibili" />
        </x-slot:barra>

        {{-- Risultati --}}
        @if ($annunci->isEmpty())
            <div class="rr-catalogo__vuoto">
                <p class="rr-empty">Nessun annuncio corrisponde alla ricerca.</p>
                <a href="{{ route('rentroom.annunci.index') }}" class="rr-btn rr-btn--small">Azzera filtri</a>
            </div>
        @else
            <div class="rr-grid">
                @foreach ($annunci as $annuncio)
                    <x-rentroom.annuncio-card :annuncio="$annuncio" :poli="$poli" :polo-scelto="$polo" />
                @endforeach
            </div>

            {{ $annunci->links('rentroom.paginazione') }}
        @endif

    </x-rentroom.catalogo-layout>

@endsection
