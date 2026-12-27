@extends('rentroom.layouts.layout')

@use('App\Models\RentRoom\Annuncio')
@use('App\Models\RentRoom\Enums\TipologiaAlloggio')
@use('App\Http\Middleware\RicordaProvenienzaForm')

@section('title', 'Pubblica un annuncio Cercasi | RentRoom')

@section('pageCSS')
    @vite(['resources/css/rentroom/styleAnnunci.css'])
@endsection

@php
    // Il primo errore del form: il campo corrispondente prende il focus (i campi x-rentroom.field lo fanno da soli).
    $primoErrore = $errors->keys()[0] ?? null;
@endphp

@section('content')

<div class="rr-page-header rr-page-header--form">
    <h1>Cerco casa</h1>
</div>

@if ($blocco)

    {{-- Ha già un cercasi aperto: al posto del form, il motivo ed il link all'annuncio bloccante --}}
    <x-rentroom.blocco-annuncio :blocco="$blocco" />

@else

<form method="POST" action="{{ route('rentroom.annunci.studente.store', 'cercasi') }}" class="rr-form">
    @csrf

    {{-- Errore generale (es. limiti sugli annunci già aperti dello studente) --}}
    @error('annuncio')
        <div class="rr-banner">{{ $message }}</div>
    @enderror

    <div class="rr-form__grid">
        <x-rentroom.field name="titolo" label="Titolo dell'annuncio" required wide maxlength="150"
                          hint="Es. «Studente cerca stanza vicino a Coppito»." />

        <x-rentroom.field name="descrizione" label="Presentati e descrivi cosa cerchi" type="textarea" wide maxlength="2000"
                          hint="Corso di studi, abitudini, durata del contratto che ti serve, luoghi di interesse che preferiresti nelle vicinanze..." />

        {{-- Cosa si cerca: facoltativo --}}
        <div class="rr-field">
            <label for="tipologia">Cosa cerchi</label>
            <select id="tipologia" name="tipologia" @if ($primoErrore === 'tipologia') autofocus @endif>
                <option value="">Indifferente</option>
                @foreach (TipologiaAlloggio::cases() as $tipologia)
                    <option value="{{ $tipologia->value }}" @selected(old('tipologia') === $tipologia->value)>
                        {{ $tipologia->etichetta() }}
                    </option>
                @endforeach
            </select>
            @error('tipologia')
                <small class="rr-field__error">{{ $message }}</small>
            @enderror
        </div>

        {{-- Polo vicino al quale si vorrebbe abitare: facoltativo --}}
        <div class="rr-field">
            <label for="polo_preferito_id">Vicino a quale polo universitario vorresti abitare?</label>
            <select id="polo_preferito_id" name="polo_preferito_id" @if ($primoErrore === 'polo_preferito_id') autofocus @endif>
                <option value="">Nessuna preferenza</option>
                @foreach ($poli as $polo)
                    <option value="{{ $polo->id }}" @selected((string) old('polo_preferito_id') === (string) $polo->id)>
                        {{ $polo->nome }}
                    </option>
                @endforeach
            </select>
            @error('polo_preferito_id')
                <small class="rr-field__error">{{ $message }}</small>
            @enderror
        </div>

        <x-rentroom.field name="prezzo_mensile" label="Budget massimo mensile (€)" type="number" required min="1" max="10000" />

        <x-rentroom.field name="disponibile_dal" label="Da quando ti serve" type="date"
                          hint="Lascia vuoto se ti serve subito." />
    </div>

    <p class="rr-field__hint">
        L'annuncio apparirà nella bacheca Cercasi e resterà visibile per {{ Annuncio::DURATA_GIORNI }} giorni:
        potrai rinnovarlo o chiuderlo da «I miei annunci».
    </p>

    <div class="rr-form__actions">
        <button type="submit" class="rr-btn rr-btn--primary">Pubblica</button>
        <a href="{{ RicordaProvenienzaForm::destinazione() }}" class="rr-btn">Annulla</a>
    </div>
</form>

@endif

@endsection
