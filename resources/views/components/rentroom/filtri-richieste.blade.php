{{-- Colonna dei filtri della bacheca delle richieste: solo la tipologia di alloggio cercato.
     Non ha un form proprio: sta dentro quello di x-rentroom.catalogo-layout, che aggiunge anche il campo 
     dell'ordinamento ed i pulsanti "Applica filtri" e "Azzera filtri".
     Il budget non è tra i filtri (e non si mostra) di proposito: è un dato riservato dello studente.--}}
@props([
    'valori' => [], // filtri attuali (validati dalla Form Request)
])

@use('App\Models\RentRoom\Enums\TipologiaAlloggio')

@php
    $scelte = $valori['tipologie'] ?? [];
@endphp

<fieldset class="rr-filtri__sezione">
    <legend>Cosa cerca</legend>
    @foreach (TipologiaAlloggio::cases() as $tipologia)
        <label class="rr-check">
            <input type="checkbox" name="tipologie[]" value="{{ $tipologia->value }}"
                @checked(in_array($tipologia->value, $scelte, true))>
            {{ $tipologia->etichetta() }}
        </label>
    @endforeach

    <p class="rr-filtri__nota">Compaiono anche le richieste di chi non ha una preferenza.</p>
</fieldset>