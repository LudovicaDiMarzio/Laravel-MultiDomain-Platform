@extends('rentroom.layouts.layout')

@use('App\Models\RentRoom\Annuncio')
@use('App\Models\RentRoom\Enums\TipologiaAlloggio')
@use('App\Http\Middleware\RicordaProvenienzaForm')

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
    $disponibili = $appartamenti->filter(fn ($appartamento) => $opzioni[$appartamento->id]['disponibile']);
    $appartamentoScelto = old('appartamento_id', $disponibili->count() === 1 ? $disponibili->first()->id : '');
    $tipologiaScelta = old('tipologia', TipologiaAlloggio::Stanza->value);
    $stanzaScelta = old('stanza_id');

    // Il primo errore del form: il campo corrispondente prende il focus.
    $primoErrore = $errors->keys()[0] ?? null;
@endphp

@section('content')

<div class="rr-page-header rr-page-header--form">
    <h1>Pubblica un annuncio</h1>
</div>

@if ($blocco ?? null)

    {{-- Ogni appartamento è già occupato dai suoi annunci attivi: un solo motivo al posto del form --}}
    <x-rentroom.blocco-annuncio :blocco="$blocco" />

@else

{{-- data-offerta-form: annuncio.js lo usa per disabilitare le scelte che darebbero un conflitto;
     data-url-miei: base dei link agli annunci in conflitto --}}
<form method="POST" action="{{ route('rentroom.annunci.offerta.store') }}" class="rr-form" 
      data-offerta-form data-url-miei="{{ route('rentroom.annunci.miei') }}">
    @csrf

    {{-- Errore generale dalle regole di business (es. un annuncio comparso sullo stesso alloggio nel frattempo) --}}
    @error('annuncio')
        <div class="rr-banner">{{ $message }}</div>
    @enderror
    
    {{-- Cosa si può offrire su ogni appartamento, calcolato dal server: lo legge annuncio.js --}}
    <script type="application/json" data-disponibilita>@json($opzioni)</script>

    <div class="rr-form__grid">

        {{-- Appartamento: ogni voce dice quanti annunci attivi ha; è disabilitata se non si può offrire più nulla --}}
        <div class="rr-field rr-form__full">
            <label for="appartamento_id">Appartamento <span class="rr-field__req">*</span></label>
            <select id="appartamento_id" name="appartamento_id" required data-appartamento-select
                    @if ($primoErrore === 'appartamento_id') autofocus @endif>
                @if ($appartamenti->count() > 1)
                    <option value="">Seleziona un appartamento</option>
                @endif
                @foreach ($appartamenti as $appartamento)
                    @php $info = $opzioni[$appartamento->id]; @endphp
                    <option value="{{ $appartamento->id }}" 
                            @selected((string) $appartamentoScelto === (string) $appartamento->id)
                            @disabled(! $info['disponibile'])>
                        {{ $appartamento->indirizzo }} - {{ $appartamento->citta }}
                        · {{ $info['annunciAttivi'] }} {{ $info['annunciAttivi'] === 1 ? 'annuncio attivo' : 'annunci attivi' }}
                        @unless ($info['disponibile']) · non ci sono più opzioni disponibili @endunless
                    </option>
                @endforeach
            </select>
            @error('appartamento_id')
                <small class="rr-field__error">{{ $message }}</small>
            @enderror
        </div>

        {{-- Cosa si offre. annuncio.js disabilita le scelte non possibili per l'appartamento scelto
             e ne spiega il motivo nell'elenco sotto. L'errore del server (annuncio comparso nel frattempo) compare qui. --}}
        <fieldset class="rr-field rr-form__full rr-fieldset">
            <legend>Cosa offri <span class="rr-field__req">*</span></legend>
            <div class="rr-choice-group">
                @foreach (TipologiaAlloggio::cases() as $tipologia)
                    <label class="rr-choice">
                        <input type="radio" name="tipologia" value="{{ $tipologia->value }}"
                               data-etichetta="{{ $tipologia->etichetta() }}"
                               @checked($tipologiaScelta === $tipologia->value) required data-tipologia
                               @if ($primoErrore === 'tipologia' && $loop->first) autofocus @endif>
                        <span>{{ $tipologia->etichetta() }}</span>
                    </label>
                @endforeach
            </div>
            <ul class="rr-motivi" data-motivi-tipologie hidden></ul>
            @error('tipologia')
                <small class="rr-field__error">{{ $message }}</small>
            @enderror
        </fieldset>

        {{-- Stanza: visibile solo per "Stanza" e "Posto letto". Le opzioni di tutti gli appartamenti
             sono nell'HTML; annuncio.js mostra solo quelle dell'appartamento scelto e disabilita
             quelle non disponibili per la tipologia scelta. --}}
        <div class="rr-field rr-form__full" data-stanza-campo>
            <label for="stanza_id">Stanza <span class="rr-field__req">*</span></label>
            <select id="stanza_id" name="stanza_id" required data-stanza-select
                    @if ($primoErrore === 'stanza_id') autofocus @endif>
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
            <ul class="rr-motivi" data-motivi-stanze hidden></ul>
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
        <a href="{{ RicordaProvenienzaForm::destinazione() }}" class="rr-btn">Annulla</a>
    </div>
</form>

@endif

@endsection
