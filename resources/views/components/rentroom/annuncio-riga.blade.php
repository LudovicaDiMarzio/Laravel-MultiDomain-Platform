{{-- Riga di un annuncio nella pagina "I miei annunci": titolo, stato, dettagli e azioni.
     Le azioni compaiono solo se la Policy le consente: gli annunci chiusi o rifiutati non ne hanno. --}}
@props([
    'annuncio', // l'Annuncio, con le relazioni "appartamento" e "stanza" già caricate
])

@use('App\Models\RentRoom\Annuncio')
@use('App\Models\RentRoom\Enums\StatoAnnuncio')
@use('App\Models\RentRoom\Enums\TipoAnnuncio')

@php
    // "Scaduto" non è uno stato: è un annuncio attivo con la data di scadenza passata.
    $scaduto = $annuncio->stato === StatoAnnuncio::Attivo && $annuncio->isScaduto();
    $archiviato = ! in_array($annuncio->stato, [StatoAnnuncio::Attivo, StatoAnnuncio::InApprovazione], true);
    $classeStato = $scaduto ? 'scaduto' : str_replace('_', '-', $annuncio->stato->value);

    // Il rinnovo ha senso quando l'annuncio è scaduto o sta per scadere (entro 7 giorni): prima sarebbe confuso.
    $inScadenza = $annuncio->stato === StatoAnnuncio::Attivo && $annuncio->scade_il->lte(today()->addDays(7));
    $nuovaScadenza = today()->addDays(Annuncio::DURATA_GIORNI);

    // L'indirizzo preciso lo vede solo chi offre l'alloggio; gli studenti vedono città e zona.
    $dove = collect([
        $annuncio->tipo === TipoAnnuncio::OffertaAlloggio
            ? $annuncio->appartamento?->indirizzo
            : collect([$annuncio->appartamento?->citta, $annuncio->appartamento?->zona])->filter()->implode(' - '),
        $annuncio->stanza?->nome,
    ])->filter()->implode(' - ');
@endphp

<article id="annuncio-{{ $annuncio->id }}" @class([
    'rr-row',
    'rr-row--archiviata' => $archiviato,
    'rr-row--evidenziata' => (int) (session('evidenzia') ?? request('evidenzia')) === $annuncio->id,
])>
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
            @if ($inScadenza && ! $scaduto) · in scadenza @endif
        </p>
    </div>

    <div class="rr-row__actions">
        @can('rinnova', $annuncio)
            @if ($inScadenza)
                {{-- Il rinnovo è una POST: serve un form con token CSRF. La conferma è il riquadro di conferma.js --}}
                <form method="POST" action="{{ route('rentroom.annunci.rinnova', $annuncio) }}"
                      data-conferma-titolo="Rinnovare l'annuncio?"
                      data-conferma="L'annuncio resterà visibile per altri {{ Annuncio::DURATA_GIORNI }} giorni, fino al {{ $nuovaScadenza->format('d/m/Y') }}."
                      data-conferma-etichetta="Rinnova">
                    @csrf
                    <button type="submit" @class(['rr-btn', 'rr-btn--small', 'rr-btn--primary' => $scaduto])
                            title="Prolunga la scadenza di {{ Annuncio::DURATA_GIORNI }} giorni">
                        Rinnova (+{{ Annuncio::DURATA_GIORNI }} giorni)
                    </button>
                </form>
            @endif
        @endcan

        @can('chiudi', $annuncio)
            <form method="POST" action="{{ route('rentroom.annunci.chiudi', $annuncio) }}"
                  data-conferma-titolo="Chiudere questo annuncio?"
                  data-conferma="L'annuncio non sarà più visibile e non potrai riaprirlo: se serve, dovrai pubblicarne uno nuovo."
                  data-conferma-etichetta="Chiudi annuncio"
                  data-conferma-pericolo>
                @csrf
                <button type="submit" class="rr-btn rr-btn--small rr-btn--danger">Chiudi</button>
            </form>
        @endcan
    </div>
</article>
