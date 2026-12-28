@extends('rentroom.layouts.layout')

@use('App\Models\RentRoom\Enums\TipologiaAlloggio')

@section('title', 'Modifica annuncio | RentRoom')

@section('pageCSS')
    @vite(['resources/css/rentroom/styleAnnunci.css'])
@endsection

@php
    // Quali campi si possono modificare lo decide il tipo di annuncio (vedi TipoAnnuncio::campiModificabili()).
    $modificabili = $annuncio->tipo->campiModificabili();
    $puoModificare = fn (string $campo) => in_array($campo, $modificabili, true);

    // Per i tipi approvati dal proprietario le condizioni economiche restano quelle approvate: si mostrano e basta.
    $approvato = $annuncio->tipo->richiedeApprovazione();

    // Dove si trova l'alloggio: l'indirizzo preciso lo vede solo chi offre, gli studenti vedono città e zona.
    $dove = collect([
        $annuncio->tipo === App\Models\RentRoom\Enums\TipoAnnuncio::OffertaAlloggio
            ? $annuncio->appartamento?->indirizzo
            : collect([$annuncio->appartamento?->citta, $annuncio->appartamento?->zona])->filter()->implode(' - '),
        $annuncio->stanza?->nome,
    ])->filter()->implode(' - ');

    // Valore delle spese nel menu: '' (non specificato), '1' (incluse) o '0' (escluse); old() ha la precedenza.
    $spese = (string) old('spese_incluse', $annuncio->spese_incluse === null ? '' : (int) $annuncio->spese_incluse);

    // Primo errore del form: il campo corrispondente prende il focus (i campi x-rentroom.field lo fanno da soli).
    $primoErrore = $errors->keys()[0] ?? null;
@endphp

@section('content')

<div class="rr-page-header rr-page-header--form">
    <h1>Modifica annuncio</h1>
</div>

<form method="POST" action="{{ route('rentroom.annunci.aggiorna', $annuncio) }}" class="rr-form">
    @csrf
    @method('PUT')

    {{-- Ciò che non si cambia: il tipo e l'alloggio a cui l'annuncio si riferisce --}}
    <div class="rr-code-box">
        <div class="rr-code-box__bar">
            <span class="rr-code-box__info">
                <strong>{{ $annuncio->tipo->etichetta() }}</strong>
                @if ($annuncio->tipologia) · {{ $annuncio->tipologia->etichetta() }} @endif
                @if ($dove) · {{ $dove }} @endif
            </span>
        </div>
        @unless ($puoModificare('tipologia'))
            <p class="rr-code-box__hint">
                Il tipo di annuncio e l'alloggio non si possono cambiare. Per modificarli, chiudi questo annuncio e
                pubblicane uno nuovo.
            </p>
        @endunless
    </div>

    <div class="rr-form__grid">

        <x-rentroom.field name="titolo" label="Titolo dell'annuncio" required wide maxlength="150" :value="$annuncio->titolo" />

        <x-rentroom.field name="descrizione" label="Descrizione" type="textarea" wide maxlength="2000" :value="$annuncio->descrizione" />

        {{-- Solo il Cercasi: cosa cerca e vicino a quale polo --}}
        @if ($puoModificare('tipologia'))
            <div class="rr-field">
                <label for="tipologia">Cosa cerchi</label>
                <select id="tipologia" name="tipologia" @if ($primoErrore === 'tipologia') autofocus @endif>
                    <option value="">Indifferente</option>
                    @foreach (TipologiaAlloggio::cases() as $tipologia)
                        <option value="{{ $tipologia->value }}"
                                @selected((string) old('tipologia', $annuncio->tipologia?->value) === $tipologia->value)>
                            {{ $tipologia->etichetta() }}
                        </option>
                    @endforeach
                </select>
                @error('tipologia')
                    <small class="rr-field__error">{{ $message }}</small>
                @enderror
            </div>
        @endif

        @if ($puoModificare('polo_preferito_id'))
            <div class="rr-field">
                <label for="polo_preferito_id">Vicino a quale polo universitario vorresti abitare?</label>
                <select id="polo_preferito_id" name="polo_preferito_id" @if ($primoErrore === 'polo_preferito_id') autofocus @endif>
                    <option value="">Nessuna preferenza</option>
                    @foreach ($poli as $polo)
                        <option value="{{ $polo->id }}"
                                @selected((string) old('polo_preferito_id', $annuncio->polo_preferito_id) === (string) $polo->id)>
                            {{ $polo->nome }}
                        </option>
                    @endforeach
                </select>
                @error('polo_preferito_id')
                    <small class="rr-field__error">{{ $message }}</small>
                @enderror
            </div>
        @endif

        @if ($puoModificare('prezzo_mensile'))
            <x-rentroom.field name="prezzo_mensile"
                              :label="$annuncio->tipo === App\Models\RentRoom\Enums\TipoAnnuncio::RicercaAlloggio ? 'Budget massimo mensile (€)' : 'Prezzo mensile (€)'"
                              type="number" required min="1" max="10000" :value="$annuncio->prezzo_mensile" />
        @endif

        @if ($puoModificare('spese_incluse'))
            <div class="rr-field">
                <label for="spese_incluse">Spese</label>
                <select id="spese_incluse" name="spese_incluse">
                    <option value="">Non specificato</option>
                    <option value="1" @selected($spese === '1')>Incluse</option>
                    <option value="0" @selected($spese === '0')>Escluse</option>
                </select>
                @error('spese_incluse')
                    <small class="rr-field__error">{{ $message }}</small>
                @enderror
            </div>
        @endif

        @if ($puoModificare('deposito_cauzionale'))
            <x-rentroom.field name="deposito_cauzionale" label="Deposito cauzionale (€)" type="number" min="0" max="10000"
                              :value="$annuncio->deposito_cauzionale" />
        @endif

        @if ($puoModificare('disponibile_dal'))
            <x-rentroom.field name="disponibile_dal" label="Disponibile dal" type="date"
                              hint="Lascia vuoto se è già disponibile." :value="$annuncio->disponibile_dal?->toDateString()" />
        @endif
    </div>

    {{-- Condizioni approvate dal proprietario: si vedono ma non si cambiano --}}
    @if ($approvato)
        <div class="rr-code-box">
            <p class="rr-row__meta">
                <strong>Condizioni approvate dal proprietario</strong><br>
                € {{ number_format($annuncio->prezzo_mensile, 0, ',', '.') }} / mese
                @if ($annuncio->spese_incluse !== null) ({{ $annuncio->spese_incluse ? 'spese incluse' : 'spese escluse' }}) @endif
                @if ($annuncio->deposito_cauzionale !== null) · deposito € {{ number_format($annuncio->deposito_cauzionale, 0, ',', '.') }} @endif
                @if ($annuncio->disponibile_dal) · disponibile dal {{ $annuncio->disponibile_dal->format('d/m/Y') }} @endif
            </p>
            <p class="rr-code-box__hint">
                Prezzo, spese, deposito e disponibilità sono quelli che il proprietario ha approvato e non si possono
                cambiare. Per modificarli, chiudi l'annuncio e pubblicane uno nuovo: il proprietario dovrà approvarlo di nuovo.
            </p>
        </div>
    @endif

    <p class="rr-field__hint">La modifica non cambia la scadenza dell'annuncio.</p>

    <div class="rr-form__actions">
        <button type="submit" class="rr-btn rr-btn--primary">Salva modifiche</button>
        <a href="{{ route('rentroom.annunci.miei') }}" class="rr-btn">Annulla</a>
    </div>
</form>

@endsection
