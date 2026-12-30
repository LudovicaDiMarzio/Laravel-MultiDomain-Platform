{{-- Colonna dei filtri del catalogo, divisa in sezioni dello stesso contesto:
     tipo di annuncio, prezzo (fasce e spese), disponibilità.
     Non ha un form proprio: sta dentro quello di x-rentroom.catalogo-layout.
     Polo, tipologia dell'alloggio e luogo non sono qui perché sono già nella barra di ricerca in alto:
     ogni criterio compare una sola volta. --}}
@props([
    'valori' => [], // filtri attuali (validati dalla Form Request)
])

@use('App\Models\RentRoom\Annuncio')
@use('App\Models\RentRoom\Enums\TipoAnnuncio')

@php
    $tipiScelti = $valori['tipi'] ?? [];
    $fasceScelte = $valori['fasce'] ?? [];

    // Opzioni della disponibilità: le chiavi sono quelle di Annuncio::DISPONIBILITA_FILTRI.
    $disponibilita = [
        '' => 'Qualsiasi',
        'subito' => 'Subito',
        '30_giorni' => 'Entro 30 giorni',
        '3_mesi' => 'Entro 3 mesi',
    ];
@endphp

{{-- Mantiene l'ordinamento scelto quando si cambiano i filtri (se l'utente non ne ha scelto uno non si invia nulla) --}}
@if (! empty($valori['sort']))
    <input type="hidden" name="sort" value="{{ $valori['sort'] }}">
@endif

<fieldset class="rr-filtri__sezione">
    <legend>Tipo di annuncio</legend>
    @foreach (TipoAnnuncio::conAlloggio() as $tipo)
        <label class="rr-check">
            <input type="checkbox" name="tipi[]" value="{{ $tipo->value }}" @checked(in_array($tipo->value, $tipiScelti, true))>
            {{ $tipo->etichetta() }}
        </label>
    @endforeach
</fieldset>

<fieldset class="rr-filtri__sezione">
    <legend>Prezzo al mese</legend>

    {{-- Le fasce si possono spuntare insieme (si sommano). Anche il menu "Prezzo" della home invia "fasce[]". --}}
    @foreach (array_keys(Annuncio::FASCE_PREZZO) as $chiave)
        <label class="rr-check">
            <input type="checkbox" name="fasce[]" value="{{ $chiave }}" @checked(in_array($chiave, $fasceScelte, true))>
            {{ Annuncio::etichettaFascia($chiave) }}
        </label>
    @endforeach

    {{-- Una sola casella: o si vogliono solo gli annunci con spese incluse, o non importa --}}
    <label class="rr-check rr-check--separata">
        <input type="checkbox" name="spese_incluse" value="1" @checked(! empty($valori['spese_incluse']))>
        Solo con spese incluse
    </label>
</fieldset>

<fieldset class="rr-filtri__sezione">
    <legend>Disponibilità</legend>
    @foreach ($disponibilita as $chiave => $testo)
        <label class="rr-check">
            <input type="radio" name="disponibilita" value="{{ $chiave }}"
                @checked(($valori['disponibilita'] ?? '') === (string) $chiave)>
            {{ $testo }}
        </label>
    @endforeach
</fieldset>

<div class="rr-filtri__azioni">
    <button type="submit" class="rr-btn rr-btn--primary rr-btn--small">Applica filtri</button>
    <a href="{{ route('rentroom.annunci.index') }}" class="rr-btn rr-btn--small">Azzera filtri</a>
</div>
