{{-- Barra di ricerca della home: Dove, Polo universitario, Tipo alloggio e (solo nella home) Prezzo. Usata nella home e nel catalogo.
    Invia i campi con GET alla pagina del catalogo (rentroom.annunci.index).
    Nel catalogo i campi arrivano già compilati con i valori scelti ($valori), il prezzo non c'è (sta nella
    colonna dei filtri) e la barra sta dentro il form della pagina, che contiene anche i filtri:
    così un solo invio porta tutti i valori. --}}
@props([
    'poli', // elenco dei poli universitari (collezione di PoloUniversitario)
    'zone' => [], // zone da suggerire nel campo "Dove" (elenco di stringhe)
    'valori' => false, // filtri attuali, con le stesse chiavi dei campi (dove, polo, tipologia)
    'incorporata' => false, // true = la barra è già dentro un form: non ne crea uno proprio
    'senzaPrezzo' => false, // true = niente menu del prezzo (nel catalogo c'è già tra i filtri)
])

@use('App\Models\RentRoom\Annuncio')
@use('App\Models\RentRoom\Enums\TipologiaAlloggio')

{{-- Un form dentro un altro non è consentito in HTML: se la barra è già in un form, diventa un semplice div. --}}
@php $tag = $incorporata ? 'div' : 'form'; @endphp

<{{ $tag }} class="rr-search" @unless ($incorporata) method="GET" action="{{ route('rentroom.annunci.index') }}" @endunless>
    <fieldset class="rr-search__fields">
        <label class="rr-search__field">
            <span>Dove</span>
            {{-- list="rr-zone": il browser propone le zone dell'elenco qui sotto, ma si può scrivere qualsiasi cosa  --}}
            <input type="text" name="dove" value="{{$valori['dove'] ?? '' }}" placeholder="Città o zona" maxlength="100"
                @if (count($zone)) list="rr-zone" @endif>
        </label>

        @if (count($zone))
            <datalist id="rr-zone">
                @foreach ($zone as $zona)
                    <option value="{{ $zona }}"></option>
                @endforeach
            </datalist>
        @endif

        <label class="rr-search__field">
            <span>Polo universitario</span>
            <select name="polo">
                <option value="">Tutti</option>
                @foreach ($poli as $polo)
                    <option value="{{ $polo->id }}" @selected((string) ($valori['polo'] ?? '') === (string) $polo->id)>{{ $polo->nome }}</option>
                @endforeach
            </select>
        </label>

        {{-- È la tipologia dell'alloggio (intero, stanza, posto letto); il tipo di annuncio è nella colonna dei filtri. --}}
        <label class="rr-search__field">
            <span>Alloggio</span>
            <select name="tipologia">
                <option value="">Tutti</option>
                @foreach (TipologiaAlloggio::cases() as $tipologia)
                    <option value="{{ $tipologia->value }}" @selected(($valori['tipologia'] ?? '') === $tipologia->value)>{{ $tipologia->etichetta() }}</option>
                @endforeach
            </select>
        </label>

        {{-- Stesse fasce della colonna dei filtri. Il nome "fasce[]" è lo stesso delle caselle: arrivando nel 
             catalogo, la fascia scelta qui risulta già spuntata. "Tutti" invia un valore vuoto (si scarta). --}}
        @unless ($senzaPrezzo)
            <label class="rr-search__field">
                <span>Prezzo</span>
                <select name="fasce[]">
                    <option value="">Tutti</option>
                    @foreach (array_keys(Annuncio::FASCE_PREZZO) as $chiave)
                        <option value="{{ $chiave }}">{{ Annuncio::etichettaFascia($chiave) }}</option>
                    @endforeach
                </select>
            </label>
        @endunless

        <button type="submit" class="rr-search__btn" aria-label="Cerca">
            <i class="bx bx-search"></i>
        </button>
    </fieldset>
</{{ $tag }}>