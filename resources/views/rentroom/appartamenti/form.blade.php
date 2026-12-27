@extends('rentroom.layouts.layout')

@php
    // Vincoli dovuti agli annunci aperti, per id della stanza (li passa il controller in modifica; in
    // creazione non ci sono): per ogni stanza con annunci aperti, quanti sono e il minimo di posti letto.
    $vincoli ??= [];

    // Se il form torna indietro per un errore di validazione, ripristina le stanze da old();
    // altrimenti carica quelle già salvate nel DB (in modifica) o una stanza predefinita (in creazione).
    $stanzeForm = old('stanze', $appartamento->stanze->map(fn ($stanza) => [
        'id' => $stanza->id,
        'nome' => $stanza->nome,
        'posti_letto' => $stanza->posti_letto,
        'superficie' => $stanza->superficie,
    ])->toArray());

    if (empty($stanzeForm)) {
        $stanzeForm = [
            ['id' => null, 'nome' => 'Camera 1', 'posti_letto' => 1, 'superficie' => null],
        ];
    }
@endphp

@section('title', ($appartamento->exists ? 'Modifica appartamento' : 'Nuovo appartamento').' | RentRoom')

@section('pageCSS')
    @vite(['resources/js/rentroom/appartamento.js'])
@endsection

@section('content')

<div class="rr-page-header rr-page-header--form">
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

    @if ($appartamento->exists)
        <div class="rr-code-box">
            <div class="rr-code-box__bar">
                <div class="rr-code-box__info">
                    <span>Codice appartamento: <strong>{{ $appartamento->codice }}</strong></span>

                    <button type="button"
                            class="rr-info-btn"
                            data-toggle-info="codice-appartamento-info"
                            aria-expanded="false"
                            aria-controls="codice-appartamento-info"
                            aria-label="Informazioni sul codice appartamento">
                        <i class="bx bx-info-circle"></i>
                    </button>
                </div>

                <button type="button"
                        class="rr-btn rr-btn--small"
                        data-copia-codice="{{ $appartamento->codice }}">
                    Copia codice
                </button>
            </div>

            <p id="codice-appartamento-info" class="rr-code-box__hint" hidden>
                Comunica questo codice agli inquilini dell'appartamento: potranno usarlo per collegare annunci di subentro o ricerca coinquilino a questo immobile (che resteranno comunque soggetti alla tua approvazione).
            </p>
        </div>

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

    <hr class="rr-form__divider">

    <div class="rr-form__divider-head">
        <div>
            <h2>Composizione stanze</h2>
            <p class="rr-field__hint">Inserisci almeno una stanza (per un monolocale lascia la singola camera).</p>
        </div>

        <button type="button" class="rr-btn rr-btn--small" data-aggiungi-stanza>
            + Aggiungi stanza
        </button>
    </div>

    @error('stanze')
        <small class="rr-field__error">{{ $message }}</small>
    @enderror

    <div class="rr-stanze-list" data-stanze-lista data-prossimo-indice="{{ count($stanzeForm) }}">
        @foreach ($stanzeForm as $indice => $stanza )
            @php
                // Una stanza con annunci aperti non si può rimuovere e ha un minimo di posti letto (regole I2 e I3).
                $vincolo = $vincoli[(int) ($stanza['id'] ?? 0)] ?? null;
                $minimoPosti = $vincolo['minimo_posti'] ?? 1;
            @endphp

            <div class="rr-stanza-row" data-stanza-riga>
                <input type="hidden" name="stanze[{{ $indice }}][id]" value="{{ $stanza['id'] ?? '' }}">

                <div class="rr-field">
                    <label for="stanza_nome_{{ $indice }}">Nome stanza <span class="rr-field__req">*</span></label>
                    <input id="stanza_nome_{{ $indice }}" type="text"
                           name="stanze[{{ $indice }}][nome]"
                           value="{{ $stanza['nome'] ?? '' }}"
                           maxlength="100" required>
                    @error("stanze.{$indice}.nome")
                        <small class="rr-field__error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="rr-field">
                    <label for="stanza_posti_{{ $indice }}">Posti letto <span class="rr-field__req">*</span></label>
                    <input id="stanza_posti_{{ $indice }}" type="number"
                           name="stanze[{{ $indice }}][posti_letto]"
                           value="{{ $stanza['posti_letto'] ?? 1 }}"
                           min="{{ $minimoPosti }}" max="10" required>
                    @if ($minimoPosti > 1)
                        <small class="rr-field__hint">Minimo {{ $minimoPosti }}: la stanza ha annunci aperti per posto letto.</small>
                    @endif
                    @error("stanze.{$indice}.posti_letto")
                        <small class="rr-field__error">{{ $message }}</small>
                    @enderror
                </div>

                <div class="rr-field">
                    <label for="stanza_sup_{{ $indice }}">Superficie (m²)</label>
                    <input id="stanza_sup_{{ $indice }}" type="number"
                           name="stanze[{{ $indice }}][superficie]"
                           value="{{ $stanza['superficie'] ?? '' }}"
                           min="4" max="500">
                    @error("stanze.{$indice}.superficie")
                        <small class="rr-field__error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- "Rimuovi" resta visibile ma disattivato quando non si può usare, con il motivo accanto.
                     data-bloccata dice a appartamento.js di non riattivarlo mai; con una sola stanza lo
                     disattiva lo script, perché dipende dalle righe presenti nella pagina. --}}
                <div class="rr-stanza-row__azione">
                    <button type="button" class="rr-btn rr-btn--small rr-btn--danger" data-rimuovi-stanza
                            @if ($vincolo) disabled data-bloccata aria-describedby="stanza_nota_{{ $indice }}" @endif>
                        Rimuovi
                    </button>
                    @if ($vincolo)
                        <small id="stanza_nota_{{ $indice }}" class="rr-stanza-row__nota">
                            Ha {{ $vincolo['annunci'] }} {{ $vincolo['annunci'] === 1 ? 'annuncio aperto' : 'annunci aperti' }}:
                            chiudili per poterla rimuovere.
                        </small>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- Modello HTML nascosto clonato da appartamento.js quando si clicca "+ Aggiungi stanza" --}}
    <template data-stanza-template>
        <div class="rr-stanza-row" data-stanza-riga>
            <input type="hidden" name="stanze[__INDEX__][id]" value="">

            <div class="rr-field">
                <label for="stanza_nome___INDEX__">Nome stanza <span class="rr-field__req">*</span></label>
                <input id="stanza_nome___INDEX__" type="text"
                       name="stanze[__INDEX__][nome]"
                       value="Camera __NUM__"
                       maxlength="100" required>
            </div>

            <div class="rr-field">
                <label for="stanza_posti___INDEX__">Posti letto <span class="rr-field__req">*</span></label>
                <input id="stanza_posti___INDEX__" type="number"
                       name="stanze[__INDEX__][posti_letto]"
                       value="1"
                       min="1" max="10" required>
            </div>

            <div class="rr-field">
                <label for="stanza_sup___INDEX__">Superficie (m²)</label>
                <input id="stanza_sup___INDEX__" type="number"
                       name="stanze[__INDEX__][superficie]"
                       min="4" max="500">
            </div>

            <div class="rr-stanza-row__azione">
                <button type="button" class="rr-btn rr-btn--small rr-btn--danger" data-rimuovi-stanza>
                    Rimuovi
                </button>
            </div>
        </div>
    </template>

    <div class="rr-form__actions">
        <button type="submit" class="rr-btn rr-btn--primary">Salva</button>
        <a href="{{ route('rentroom.appartamenti.index') }}" class="rr-btn">Annulla</a>
    </div>
</form>

@endsection