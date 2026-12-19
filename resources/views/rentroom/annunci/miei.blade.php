@extends('rentroom.layouts.layout')

@use('App\Models\RentRoom\Enums\StatoAnnuncio')
@use('App\Models\RentRoom\Enums\TipoAnnuncio')

@section('title', 'I miei annunci | RentRoom')

@section('pageCSS')
    @vite(['resources/css/rentroom/styleAnnunci.css'])
@endsection

@section('content')

<div class="rr-page-header">
    <h1>I miei annunci</h1>

    {{-- Per ora solo il proprietario ha un annuncio da pubblicare; per gli studenti arriverà la scelta del tipo --}}
    @can('creaOfferta', App\Models\RentRoom\Annuncio::class)
        <x-rentroom.pulsante route="rentroom.annunci.offerta.create" class="rr-btn--primary">
            Pubblica annuncio
        </x-rentroom.pulsante>
    @endcan
</div>

@if ($annunci->isEmpty())
    <p class="rr-empty">Non hai ancora pubblicato nessun annuncio.</p>
@else
    <div class="rr-list">
        @foreach ($annunci as $annuncio)
            @php
                // "Scaduto" non è uno stato: è un annuncio attivo con la data di scadenza passata.
                $scaduto = $annuncio->stato === StatoAnnuncio::Attivo && $annuncio->isScaduto();
                $classeStato = $scaduto ? 'scaduto' : str_replace('_', '-', $annuncio->stato->value);
                // L'indirizzo preciso lo vede solo chi offre l'alloggio; gli studenti vedono città e zona.
                $dove = collect([
                    $annuncio->tipo === TipoAnnuncio::OffertaAlloggio
                        ? $annuncio->appartamento?->indirizzo
                        : collect([$annuncio->appartamento?->citta, $annuncio->appartamento?->zona])->filter()->implode(' - '),
                    $annuncio->stanza?->nome,
                ])->filter()->implode(' - ');
            @endphp

            <article @class(['rr-row', 'rr-row--evidenziata' => (int) session('evidenzia') === $annuncio->id])>
                <div class="rr-row__main">
                    <div class="rr-row__heading">
                        <h2 class="rr-row__title">{{ $annuncio->titolo }}</h2>
                        <span class="rr-status rr-status--{{ $classeStato }}">
                            {{ $scaduto ? 'Scaduto' : $annuncio->stato->etichetta() }}
                        </span>
                    </div>

                    <p class="rr-row__meta">
                        {{ $annuncio->tipo->etichetta() }}
                        @if ($annuncio->tipologia) · {{ $annuncio->tipologia->etichetta() }} @endif
                        @if ($dove) · {{ $dove }} @endif
                    </p>
                    <p class="rr-row__meta">
                        @if ($annuncio->prezzo_mensile !== null)
                            € {{ number_format($annuncio->prezzo_mensile, 0, ',', '.') }} / mese
                            @if ($annuncio->spese_incluse !== null)
                                ({{ $annuncio->spese_incluse ? 'spese incluse' : 'spese escluse' }})
                            @endif
                            ·
                        @endif
                        {{ $scaduto ? 'Scaduto il' : 'Scade il' }} {{ $annuncio->scade_il->format('d/m/Y') }}
                    </p>
                </div>

                <div class="rr-row__actions">
                    @can('rinnova', $annuncio)
                        {{-- Il rinnovo è una POST: serve un form con token CSRF --}}
                        <form method="POST" action="{{ route('rentroom.annunci.rinnova', $annuncio) }}">
                            @csrf
                            <button type="submit" @class(['rr-btn', 'rr-btn--small', 'rr-btn--primary' => $scaduto])>Rinnova</button>
                        </form>
                    @endcan

                    @can('chiudi', $annuncio)
                        <form method="POST" action="{{ route('rentroom.annunci.chiudi', $annuncio) }}"
                              onsubmit="return confirm('Chiudere questo annuncio? Non sarà più visibile.');">
                            @csrf
                            <button type="submit" class="rr-btn rr-btn--small rr-btn--danger">Chiudi</button>
                        </form>
                    @endcan
                </div>
            </article>
        @endforeach
    </div>
@endif

@endsection
