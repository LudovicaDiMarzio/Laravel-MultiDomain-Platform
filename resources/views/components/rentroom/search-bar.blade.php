{{-- Barra di ricerca della home: Dove, Polo universitario, Tipo, Prezzo max.
     Per ora è disattivata: si attiva da sola quando esiste la rotta della pagina dei risultati. --}}
@props([
    'poli', // elenco dei poli universitari (collezione di PoloUniversitario)
])

@use('App\Models\RentRoom\Enums\TipologiaAlloggio')

@php $attiva = Route::has('rentroom.annunci.index'); @endphp

<form class="rr-search" method="GET" action="{{ $attiva ? route('rentroom.annunci.index') : '#' }}">
    {{-- Un fieldset disattivato disabilita in blocco tutti i campi che contiene --}}
    <fieldset class="rr-search__fields" @disabled(! $attiva)>
        <label class="rr-search__field">
            <span>Dove</span>
            <input type="text" name="dove" placeholder="Città o zona" maxlength="100">
        </label>

        <label class="rr-search__field">
            <span>Polo universitario</span>
            <select name="polo">
                <option value="">Tutti</option>
                @foreach ($poli as $polo)
                    <option value="{{ $polo->id }}">{{ $polo->nome }}</option>
                @endforeach
            </select>
        </label>

        <label class="rr-search__field">
            <span>Tipo</span>
            <select name="tipologia">
                <option value="">Tutti</option>
                @foreach (TipologiaAlloggio::cases() as $tipologia)
                    <option value="{{ $tipologia->value }}">{{ $tipologia->etichetta() }}</option>
                @endforeach
            </select>
        </label>

        <label class="rr-search__field">
            <span>Prezzo max</span>
            <input type="number" name="prezzo_max" min="0" step="10" placeholder="€ al mese">
        </label>

        <button type="submit" class="rr-search__btn" aria-label="Cerca">
            <i class="bx bx-search"></i>
        </button>
    </fieldset>

    @unless ($attiva)
        <p class="rr-search__hint">La ricerca sarà disponibile a breve.</p>
    @endunless
</form>