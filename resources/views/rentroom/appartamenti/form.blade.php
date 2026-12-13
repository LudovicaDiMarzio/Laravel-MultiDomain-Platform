@extends('rentroom.layouts.layout')

@section('title', ($appartamento->exists ? 'Modifica appartamento' : 'Nuovo appartamento').' | RentRoom')

@section('content')

<div class="rr-page-header">
    <h1>{{ $appartamento->exists ? 'Modifica appartamento' : 'Nuovo appartamento' }}</h1>
</div>

<form method="POST" class="rr-form"
      action="{{ $appartamento->exists
          ? route('rentroom.appartamenti.update', $appartamento)
          : route('rentroom.appartamenti.store') }}">
    @csrf
    {{-- I form HTML conoscono solo GET e POST: la modifica si invia come POST con metodo simulato PUT --}}
    @if ($appartamento->exists)
        @method('PUT')
    @endif

    <div class="rr-form__grid">
        <x-rentroom.field name="citta" label="Città" :value="$appartamento->citta" required maxlength="100" />
        <x-rentroom.field name="zona" label="Zona" :value="$appartamento->zona" maxlength="100"
                          hint="Quartiere o zona: compare nelle card degli annunci." />

        <x-rentroom.field name="indirizzo" label="Indirizzo" :value="$appartamento->indirizzo" required wide maxlength="255"
                          hint="L'indirizzo preciso non viene mostrato a tutti." />

        <x-rentroom.field name="numero_bagni" label="Numero di bagni" type="number" :value="$appartamento->numero_bagni"
                          required min="1" max="10" />
        <x-rentroom.field name="superficie" label="Superficie (m²)" type="number" :value="$appartamento->superficie"
                          min="10" max="1000" />

        <x-rentroom.field name="descrizione" label="Descrizione" type="textarea" :value="$appartamento->descrizione" wide maxlength="2000" />

        {{-- Provvisorio: nella fetta 1C questi due campi diventano un segnaposto sulla mappa --}}
        <x-rentroom.field name="latitudine" label="Latitudine" type="number" :value="$appartamento->latitudine" step="any"
                          hint="Facoltativa (provvisoria: sarà scelta sulla mappa)." />
        <x-rentroom.field name="longitudine" label="Longitudine" type="number" :value="$appartamento->longitudine" step="any" />
    </div>

    <div class="rr-form__actions">
        <button type="submit" class="rr-btn rr-btn--primary">Salva</button>
        <a href="{{ route('rentroom.appartamenti.index') }}" class="rr-btn">Annulla</a>
    </div>
</form>

@endsection