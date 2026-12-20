{{-- Form di "cerco coinquilino" e di "subentro". Tre possibilità, tutte calcolate dal server:
     - $blocco: lo studente ha già un annuncio che glielo impedisce, si mostra il motivo al posto del form;
     - passo 1 ($appartamento null): si chiede il coside dato dal proprietario (richiesta GET, senza salvare nulla);
     - passo 2: il resto del form, salvato con una POST. Il menu "Cosa offri" elenca già le sole scelte possibili. --}}
@extends('rentroom.layouts.layout')

@use('App\Models\RentRoom\Annuncio')
@use('App\Models\RentRoom\Enums\TipoAnnuncio')

@php
    $isSubentro = $tipoAnnuncio === TipoAnnuncio::Subentro;
    $titoloPagina = $isSubentro ? 'Annuncio di subentro' : 'Annuncio cercasi coinquilino';
    $slug = $tipoAnnuncio->slug();
@endphp

@section('title', $titoloPagina.' | RentRoom')

@section('pageCSS')
    @vite(['resources/css/rentroom/styleAnnunci.css'])
@endsection

@section('content')

<div class="rr-page-header rr-page-header--form">
    <h1>{{ $titoloPagina }}</h1>
</div>

@if ($blocco)

    {{-- Ha già un annuncio dello stesso tipo aperto --}}
    <x-rentroom.blocco-annuncio :blocco="$blocco" />

@elseif ($appartamento === null)

    {{-- ===================== PASSO 1: codice dell'appartamento ===================== --}}
    <form method="GET" action="{{ route('rentroom.annunci.studente.create', $slug) }}" class="rr-form">
        <p class="rr-form__intro">
            Per collegare l'annuncio all'appartamento in cui vivi, inserisci il <strong>codice appartamento</strong>
            che ti ha comunicato il proprietario (ha questo aspetto: RR-K7M2QX).
        </p>

        <div class="rr-form__grid">
            <x-rentroom.field name="codice" label="Codice appartamento" required wide maxlength="10"
                              placeholder="RR-XXXXXX" autocomplete="off"
                              hint="Il proprietario dovrà approvare l'annuncio prima che venga pubblicato." />
        </div>

        <div class="rr-form__actions">
            <button type="submit" class="rr-btn rr-btn--primary">Continua</button>
            <a href="{{ url()->previous(route('rentroom.annunci.miei')) }}" class="rr-btn">Annulla</a>
        </div>
    </form>

@else

    {{-- ===================== PASSO 2: dati dell'annuncio ===================== --}}
    <form method="POST" action="{{ route('rentroom.annunci.studente.store', $slug) }}" class="rr-form">
        @csrf

        {{-- Il codice resta nel form: il server ritrova l'appartamento da lì (nessun id arriva dal browser) --}}
        <input type="hidden" name="codice" value="{{ $appartamento->codice }}">

        {{-- Errore generale (es. limiti sugli annunci già aperti dello studente) --}}
        @error('annuncio')
            <div class="rr-banner">{{ $message }}</div>
        @enderror

        {{-- Riepilogo: solo città e zona, l'indirizzo preciso non si mostra a chi conosce il codice --}}
        <div class="rr-code-box">
            <div class="rr-code-box__bar">
                <span class="rr-code-box__info">
                    Appartamento: <strong>{{ collect([$appartamento->citta, $appartamento->zona])->filter()->implode(' - ') }}</strong>
                    · codice <strong>{{ $appartamento->codice }}</strong>
                </span>
                <a href="{{ route('rentroom.annunci.studente.create', $slug) }}" class="rr-btn rr-btn--small">Cambia codice</a>
            </div>
        </div>

        <p class="rr-form__intro">
            L'annuncio sarà inviato al proprietario dell'appartamento e verrà pubblicato solo dopo la sua approvazione.
        </p>

        <div class="rr-form__grid">

            {{-- Cosa si offre: una voce per ogni stanza intera e per ogni posto letto delle stanze condivise.
                 Le voci che i limiti dello studente non permettono sono già disabilitate, e i motivi stanno sotto. --}}
            <div class="rr-field rr-form__full">
                <label for="alloggio">{{ $isSubentro ? 'Cosa lasci' : 'Cosa offri' }} <span class="rr-field__req">*</span></label>

                <select id="alloggio" name="alloggio" required>
                    <option value="">Seleziona una stanza o un posto letto</option>
                    @foreach ($alloggi as $gruppo => $voci)
                        <optgroup label="{{ $gruppo }}">
                            @foreach ($voci as $voce)
                                <option value="{{ $voce['valore'] }}"
                                        @selected(old('alloggio') === $voce['valore'])
                                        @disabled($voce['blocco'])>
                                    {{ $voce['etichetta'] }}@if ($voce['blocco']) (non disponibile)@endif
                                </option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>

                <x-rentroom.elenco-motivi :motivi="$bloccate" />
                <x-rentroom.elenco-motivi :motivi="$avvertite" :avviso="true" />

                {{-- La scelta arriva come "tipologia:id": la Request la divide in tipologia e stanza, quindi
                     l'errore può essere su uno dei due campi --}}
                @php $erroreAlloggio = $errors->first('alloggio') ?: $errors->first('tipologia') ?: $errors->first('stanza_id'); @endphp
                @if ($erroreAlloggio)
                    <small class="rr-field__error">{{ $erroreAlloggio }}</small>
                @endif
            </div>

            <x-rentroom.field name="titolo" label="Titolo dell'annuncio" required wide maxlength="150"
                              :hint="$isSubentro ? 'Es. «Subentro da marzo in appartamento condiviso».' : 'Es. «Cercasi coinquilino per completare un appartamento».'" />

            <x-rentroom.field name="descrizione" label="Descrizione" type="textarea" wide maxlength="2000" />

            <x-rentroom.field name="prezzo_mensile" label="Prezzo mensile (€)" type="number" required min="1" max="10000"
                              hint="Per un posto letto indica il prezzo del singolo posto." />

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

            <x-rentroom.field name="coinquilini_presenti" label="Coinquilini presenti" type="number" min="1" max="10"
                              :required="! $isSubentro"
                              :hint="$isSubentro ? 'Facoltativo: quante persone vivono nell\'appartamento, te compreso.' : 'Quante persone vivono già nell\'appartamento, te compreso.'" />

            <x-rentroom.field name="disponibile_dal" :label="$isSubentro ? 'Da quando si libera' : 'Disponibile dal'" type="date"
                              :required="$isSubentro"
                              :hint="$isSubentro ? null : 'Lascia vuoto se è già disponibile.'" />
        </div>

        <div class="rr-form__actions">
            <button type="submit" class="rr-btn rr-btn--primary">Invia per l'approvazione</button>
            <a href="{{ route('rentroom.annunci.studente.create', $slug) }}" class="rr-btn">Annulla</a>
        </div>
    </form>

@endif

@endsection