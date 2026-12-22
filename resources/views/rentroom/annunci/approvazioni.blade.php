@extends('rentroom.layouts.layout')

@section('title', 'Annunci da approvare | RentRoom')

@section('pageCSS')
    @vite(['resources/css/rentroom/styleAnnunci.css'])
@endsection

@section('content')

<div class="rr-page-header">
    <h1>Annunci da approvare</h1>
</div>

<p class="rr-form__intro">
    Gli studenti che vivono nei tuoi appartamenti possono pubblicare annunci di coinquilino o di subentro,
    ma restano invisibili finché non li approvi. Approva solo chi è davvero un tuo inquilino.
</p>

@if ($annunci->isEmpty())
    <p class="rr-empty">Non ci sono annunci in attesa di approvazione.</p>
@else
    <div class="rr-list">
        @foreach ($annunci as $annuncio)
            @php
                // Dettaglio del conflitto con annunci già attivi (messaggio + annunci), oppure null se si può approvare.
                $conflitto = $conflitti[$annuncio->id];
                $dove = collect([$annuncio->appartamento->indirizzo, $annuncio->stanza?->nome])->filter()->implode(' - ');
            @endphp

            <article class="rr-row">
                <div class="rr-row__main">
                    <div class="rr-row__heading">
                        <h2 class="rr-row__title">{{ $annuncio->titolo }}</h2>
                        <span class="rr-status rr-status--in-approvazione">{{ $annuncio->tipo->etichetta() }}</span>
                    </div>

                    <p class="rr-row__meta">
                        Richiesto da <strong>{{ $annuncio->autore->nome }} {{ $annuncio->autore->cognome }}</strong>
                        · {{ $dove }}
                        @if ($annuncio->tipologia) ({{ $annuncio->tipologia->etichetta() }}) @endif
                    </p>
                    <p class="rr-row__meta">
                        € {{ number_format($annuncio->prezzo_mensile, 0, ',', '.') }} / mese
                        · <x-rentroom.disponibilita-annuncio :annuncio="$annuncio" />
                        @if ($annuncio->coinquilini_presenti) · {{ $annuncio->coinquilini_presenti }} persone già presenti @endif
                    </p>

                    {{-- Annunci in conflitto: si elencano con il pulsante per chiuderli, poi si potrà approvare --}}
                    @if ($conflitto)
                        <div class="rr-row__alert">
                            <i class="bx bx-error-circle"></i>
                            <div>
                                <p>{{ $conflitto['messaggio'] }} Per poter approvare questa richiesta chiudi prima:</p>

                                <ul class="rr-conflitti">
                                    @foreach ($conflitto['annunci'] as $inConflitto)
                                        <li>
                                            <span>
                                                <strong>{{ $inConflitto->titolo }}</strong>
                                                ({{ $inConflitto->tipo->etichetta() }},
                                                {{ (int) $inConflitto->autore_id === (int) auth('rentroom')->id()
                                                    ? 'tuo'
                                                    : 'di '.$inConflitto->autore->nome.' '.$inConflitto->autore->cognome }}@if ($inConflitto->stanza), {{ $inConflitto->stanza->nome }}@endif)
                                            </span>

                                            {{-- Il proprietario può chiudere gli annunci sui propri appartamenti, anche di studenti --}}
                                            <form method="POST" action="{{ route('rentroom.annunci.chiudi', $inConflitto) }}"
                                                data-conferma-titolo="Chiudere questo annuncio?" 
                                                data-conferma="L'annuncio non sarà più visibile."
                                                data-conferma-etichetta="Chiudi annuncio" data-conferma-pericolo
                                                @csrf
                                                <button type="submit" class="rr-btn rr-btn--small rr-btn--danger">Chiudi</button>
                                            </form>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="rr-row__actions">
                    @unless ($conflitto)
                        <form method="POST" action="{{ route('rentroom.annunci.approva', $annuncio) }}">
                            @csrf
                            <button type="submit" class="rr-btn rr-btn--small rr-btn--primary">Approva</button>
                        </form>
                    @endunless

                    <form method="POST" action="{{ route('rentroom.annunci.rifiuta', $annuncio) }}"
                        data-conferma-titolo="Rifiutare la richiesta?" 
                        data-conferma="Lo studente vedrà l'annuncio come rifiutato."
                        data-conferma-etichetta="Rifiuta" data-conferma-pericolo
                        @csrf
                        {{-- TODO: DEVO ELIMINARE IL BUTTON QUI SOTTO? FORSE DEVO METTERLO FUORI DAL FORM --}}
                        <button type="submit" class="rr-btn rr-btn--small rr-btn--danger">Rifiuta</button>
                    </form>
                </div>
            </article>
        @endforeach
    </div>
@endif

@endsection
