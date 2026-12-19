@extends('rentroom.layouts.layout')

@use('App\Models\RentRoom\Annuncio')
@use('App\Models\RentRoom\Enums\TipologiaAlloggio')

@section('title', 'Pubblica un annuncio | RentRoom')

@section('pageCSS')
    @vite([
        'resources/css/rentroom/styleAnnunci.css', 
        'resources/js/rentroom/annuncio.js'
        ])
@endsection

@php
    // Con un solo appartamento lo si preseleziona; altrimenti si ripristina la scelta fatta
    // prima dell'errore di validazione (old) o si lascia vuoto.
    $appartamentoScelto = old('appartamento_id', $appartamenti->count() === 1 ? $appartamenti->first()->id : '');
    $tipologiaScelta = old('tipologia', TipologiaAlloggio::Stanza->value);
    $stanzaScelta = old('stanza_id');
@endphp

@section('content')
{{-- TODO: Vedi modifica sotto (nome classe header) --}}
<div class="rr-page-header rr-page-header--form">
    <h1>Pubblica un annuncio</h1>
</div>

{{-- data-offerta-form: annuncio.js lo usa per mostrare la stanza solo quando serve --}}
<form method="POST" action="{{ route('rentroom.annunci.offerta.store') }}" class="rr-form" data-offerta-form>
    @csrf

    <div class="rr-form__grid">

        {{-- Appartamento --}}
        <div class="rr-field rr-form__full">
            <label for="appartamento_id">Appartamento <span class="rr-field__req">*</span></label>
            <select id="appartamento_id" name="appartamento_id" required data-appartamento-select>
                @if ($appartamenti->count() > 1)
                    <option value="">Seleziona un appartamento</option>
                @endif
                @foreach ($appartamenti as $appartamento)
                    <option value="{{ $appartamento->id }}" @selected((string) $appartamentoScelto === (string) $appartamento->id)>
                        {{ $appartamento->indirizzo }} - {{ $appartamento->citta }}
                    </option>
                @endforeach
            </select>
            @error('appartamento_id')
                <small class="rr-field__error">{{ $message }}</small>
            @enderror
        </div>

        {{-- Cosa si offre. L'errore anti-doppioni (annuncio già attivo) compare qui sotto. --}}
        <fieldset class="rr-field rr-form__full rr-fieldset">
            <legend>Cosa offri <span class="rr-field__req">*</span></legend>
            <div class="rr-choice-group">
                @foreach (TipologiaAlloggio::cases() as $tipologia)
                    <label class="rr-choice">
                        <input type="radio" name="tipologia" value="{{ $tipologia->value }}"
                               @checked($tipologiaScelta === $tipologia->value) required data-tipologia>
                        <span>{{ $tipologia->etichetta() }}</span>
                    </label>
                @endforeach
            </div>
            @error('tipologia')
                <small class="rr-field__error">{{ $message }}</small>
            @enderror
        </fieldset>

        {{-- Stanza: visibile solo per "Stanza" e "Posto letto". Le opzioni di tutti gli appartamenti
             sono nell'HTML; annuncio.js mostra solo quelle dell'appartamento scelto. --}}
        <div class="rr-field rr-form__full" data-stanza-campo>
            <label for="stanza_id">Stanza <span class="rr-field__req">*</span></label>
            <select id="stanza_id" name="stanza_id" required data-stanza-select>
                <option value="">Seleziona una stanza</option>
                @foreach ($appartamenti as $appartamento)
                    @foreach ($appartamento->stanze as $stanza)
                        <option value="{{ $stanza->id }}" data-appartamento="{{ $appartamento->id }}"
                                @selected((string) $stanzaScelta === (string) $stanza->id)>
                            {{ $stanza->nome }} - {{ $stanza->posti_letto }} {{ $stanza->posti_letto == 1 ? 'posto letto' : 'posti letto' }}
                        </option>
                    @endforeach
                @endforeach
            </select>
            @error('stanza_id')
                <small class="rr-field__error">{{ $message }}</small>
            @enderror
        </div>

        <x-rentroom.field name="titolo" label="Titolo dell'annuncio" required wide maxlength="150"
                          hint="Es. «Stanza singola luminosa vicino a Coppito»." />

        <x-rentroom.field name="descrizione" label="Descrizione" type="textarea" wide maxlength="2000" />

        <x-rentroom.field name="prezzo_mensile" label="Prezzo mensile (€)" type="number" required min="1" max="10000"
                          hint="Per un posto letto indica il prezzo del singolo posto." />

        {{-- Spese: tre valori (incluse, escluse, non specificato = campo vuoto) --}}
        <div class="rr-field">
            <label for="spese_incluse">Spese</label>
            <select id="spese_incluse" name="spese_incluse">
                <option value="">Non specificato</option>
                <option value="1" @selected((string) old('spese_incluse') === '1')>Incluse</option>
                <option value="0" @selected((string) old('spese_incluse') === '0')>Escluse</option>
            </select>
            @error('spese_incluse')
                <small class="rr-field__error">{{ $message }}</small>
            @enderror
        </div>

        <x-rentroom.field name="deposito_cauzionale" label="Deposito cauzionale (€)" type="number" min="0" max="10000" />

        <x-rentroom.field name="disponibile_dal" label="Disponibile dal" type="date"
                          hint="Lascia vuoto se è già disponibile." />
    </div>

    <p class="rr-field__hint">
        L'annuncio sarà visibile per {{ Annuncio::DURATA_GIORNI }} giorni e potrai rinnovarlo da «I miei annunci».
    </p>

    <div class="rr-form__actions">
        <button type="submit" class="rr-btn rr-btn--primary">Pubblica</button>
        <a href="{{ route('rentroom.annunci.miei') }}" class="rr-btn">Annulla</a>
    </div>
</form>

@endsection
