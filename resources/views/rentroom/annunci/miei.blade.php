@extends('rentroom.layouts.layout')

@use('App\Models\RentRoom\Enums\StatoAnnuncio')

@section('title', 'I miei annunci | RentRoom')

@section('pageCSS')
    @vite(['resources/css/rentroom/styleAnnunci.css'])
@endsection

@php
    // Annunci in corso (attivi o in approvazione, anche se scaduti) e archivio (chiusi o rifiutati).
    [$correnti, $archiviati] = $annunci->partition(
        fn ($annuncio) => in_array($annuncio->stato, [StatoAnnuncio::Attivo, StatoAnnuncio::InApprovazione], true)
    );

    // Tra quelli in corso, gli scaduti vanno in fondo (sortBy mantiene l'ordine di arrivo a parità di valore).
    $correnti = $correnti->sortBy(fn ($annuncio) => $annuncio->isScaduto() ? 1 : 0)->values();

    // Se l'annuncio da evidenziare è nell'archivio, la sezione si apre da sola.
    $evidenziatoInArchivio = $archiviati->contains(fn ($annuncio) => (int) session('evidenzia') === $annuncio->id);
@endphp

@section('content')

<div class="rr-page-header">
    <h1>I miei annunci</h1>
    {{-- TODO: DA CAMBIARE QUESTO COMMENTO QUI SOTTO(?) --}}
    {{-- Per ora solo il proprietario ha un annuncio da pubblicare; per gli studenti arriverà la scelta del tipo --}}
    @can('creaOfferta', App\Models\RentRoom\Annuncio::class)
        <x-rentroom.pulsante route="rentroom.annunci.offerta.create" class="rr-btn--primary">
            Pubblica annuncio
        </x-rentroom.pulsante>
    @endcan
</div>

@if ($annunci->isEmpty())
    <p class="rr-empty">Non hai ancora pubblicato nessun annuncio.</p>
@else
    @if ($correnti->isEmpty())
        <p class ="rr-empty">Non hai annunci in corso.</p>
    @else
        <div class="rr-list">
            @foreach ($correnti as $annuncio)
                <x-rentroom.annuncio-riga :annuncio="$annuncio" />
            @endforeach
        </div>
    @endif

    {{-- Archivio: chiusi e rifiutati, ripiegato per non occupare spazio --}}
    @if ($archiviati->isNotEmpty())
        <details class="rr-archivio" @if ($evidenziatoInArchivio) open @endif>
            <summary>Chiusi e rifiutati ({{ $archiviati->count() }})</summary>

            <div class="rr-list">
                @foreach ($archiviati as $annuncio)
                    <x-rentroom.annuncio-riga :annuncio="$annuncio" />
                @endforeach
            </div>
        </details>
    @endif
@endif

@endsection