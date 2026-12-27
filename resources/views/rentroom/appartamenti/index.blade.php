@extends('rentroom.layouts.layout')

@section('title', 'I miei appartamenti | RentRoom')

@section('pageCSS')
    @vite(['resources/js/rentroom/appartamento.js'])
@endsection

@section('content')

<div class="rr-page-header">
    <h1>I miei appartamenti</h1>
    <x-rentroom.pulsante route="rentroom.appartamenti.create" class="rr-btn--primary">
        Aggiungi appartamento
    </x-rentroom.pulsante>
</div>

@if ($appartamenti->isEmpty())
    <p class="rr-empty">Non hai ancora inserito nessun appartamento.</p>
@else
    <div class="rr-list">
        @foreach ($appartamenti as $appartamento)
            <article class="rr-row">
                <div class="rr-row__main">
                    <div class="rr-row__heading">
                        <h2 class="rr-row__title">{{ $appartamento->indirizzo }}</h2>
                        <span class="rr-code-badge">Codice: <strong>{{ $appartamento->codice }}</strong></span>
                    </div>

                    <p class="rr-row__meta">
                        {{ collect([$appartamento->citta, $appartamento->zona])->filter()->implode(' - ') }}
                    </p>
                    <p class="rr-row__meta">
                        {{ $appartamento->stanze_count }} {{ $appartamento->stanze_count == 1 ? 'stanza' : 'stanze' }}
                        · {{ $appartamento->posti_letto_totali ?? 0 }} posti letto
                        · {{ $appartamento->numero_bagni }} {{ $appartamento->numero_bagni == 1 ? 'bagno' : 'bagni' }}
                        @if ($appartamento->superficie) · {{ $appartamento->superficie }} m² @endif
                    </p>
                </div>

                <div class="rr-row__actions">
                    <button type="button" class="rr-btn rr-btn--small" data-copia-codice="{{ $appartamento->codice }}">
                        Copia codice
                    </button>

                    <a href="{{ route('rentroom.appartamenti.edit', $appartamento) }}" class="rr-btn rr-btn--small">Modifica</a>

                    @php
                        $aperti = $apertiPerAppartamento[$appartamento->id] ?? 0;
                    @endphp

                    {{-- L'eliminazione è una DELETE: serve un form con token CSRF e il metodo simulato.
                        Con annunci aperti il pulsante è disattivato (regola I1): il server la verifica comunque. --}}
                    <form method="POST" action="{{ route('rentroom.appartamenti.destroy', $appartamento) }}"
                        data-conferma-titolo="Eliminare questo appartamento?"
                        data-conferma="Verranno eliminate anche le sue stanze e lo storico dei suoi annunci. L'operazione non può essere annullata."
                        data-conferma-etichetta="Elimina" data-conferma-pericolo>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rr-btn rr-btn--small rr-btn--danger"
                                @if ($aperti > 0) disabled aria-describedby="elimina_nota_{{ $appartamento->id }}" @endif>
                            Elimina
                        </button>
                    </form>

                    @if ($aperti > 0)
                        <small id="elimina_nota_{{ $appartamento->id }}" class="rr-row__meta">
                            Ha {{ $aperti }} {{ $aperti === 1 ? 'annuncio aperto' : 'annunci aperti' }}: chiudili per poterlo eliminare.
                        </small>
                    @endif

                </div>
            </article>
        @endforeach
    </div>
@endif

@endsection