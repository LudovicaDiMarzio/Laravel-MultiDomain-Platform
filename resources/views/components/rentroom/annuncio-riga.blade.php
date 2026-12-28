{{-- Riga di un annuncio nella pagina "I miei annunci": titolo, stato, dettagli e azioni.
     Le azioni compaiono solo se la Policy le consente: gli annunci chiusi o rifiutati non ne hanno. --}}
@props([
    'annuncio', // l'Annuncio, con le relazioni "appartamento" e "stanza" già caricate
])

@use('App\Models\RentRoom\Annuncio')
@use('App\Models\RentRoom\Enums\StatoAnnuncio')
@use('App\Models\RentRoom\Enums\TipoAnnuncio')

@php
    $archiviato = ! in_array($annuncio->stato, [StatoAnnuncio::Attivo, StatoAnnuncio::InApprovazione], true);
    $inApprovazione = $annuncio->stato === StatoAnnuncio::InApprovazione;

    // "Scaduto" non è uno stato: è un annuncio ancora in corso (attivo o in approvazione) con la data di 
    // scadenza passata. Per un annuncio in approvazione la scadenza è il termine entro cui il proprietario
    // deve rispondere: la durata della pubblicazione parte solo quando lui approva.
    $scaduto = ! $archiviato && $annuncio->isScaduto();
    $classeStato = $scaduto ? 'scaduto' : str_replace('_', '-', $annuncio->stato->value);

    $etichettaStato = match (true) {
        $scaduto && $inApprovazione => 'Richiesta scaduta',
        $scaduto => 'Scaduto',
        default => $annuncio->stato->etichetta(),
    };

    $etichettaScadenza = match (true) {
        $inApprovazione && $scaduto => 'Richiesta scaduta il',
        $inApprovazione => 'In attesa del proprietario · la richiesta scade il',
        $scaduto => 'Scaduto il',
        default => 'Scade il',
    };

    // Il rinnovo di un annuncio ha senso quando l'annuncio è scaduto o sta per scadere (entro 7 giorni): prima avrebbe poco senso.
    // Una richiesta scaduta si può reinviare subito: altrimenti resterebbe lì senza che nessuno possa approvarla.
    $inScadenza = $annuncio->stato === StatoAnnuncio::Attivo && $annuncio->scade_il->lte(today()->addDays(7));
    $reinvia = $inApprovazione && $scaduto;
    $nuovaScadenza = today()->addDays(Annuncio::DURATA_GIORNI);

    // L'indirizzo preciso lo vede solo chi offre l'alloggio; gli studenti vedono città e zona.
    $dove = collect([
        $annuncio->tipo === TipoAnnuncio::OffertaAlloggio
            ? $annuncio->appartamento?->indirizzo
            : collect([$annuncio->appartamento?->citta, $annuncio->appartamento?->zona])->filter()->implode(' - '),
        $annuncio->stanza?->nome,
    ])->filter()->implode(' - ');
@endphp

<article @class([
    'rr-row',
    'rr-row--archiviata' => $archiviato,
    'rr-row--evidenziata' => (int) session('evidenzia') === $annuncio->id,
])>
    <div class="rr-row__main">
        <div class="rr-row__heading">
            <h2 class="rr-row__title">{{ $annuncio->titolo }}</h2>
            <span class="rr-status rr-status--{{ $classeStato }}">
                {{ $etichettaStato }}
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
            {{ $etichettaScadenza }} {{ $annuncio->scade_il->format('d/m/Y') }}
            @if ($inScadenza && ! $scaduto) · in scadenza @endif
        </p>
    </div>

    <div class="rr-row__actions">
        {{-- Modifica: testi e, dove consentito, condizioni (quali campi lo decide TipoAnnuncio::campiModificabili()) --}}
        @can('modifica', $annuncio)
            <a href="{{ route('rentroom.annunci.modifica', $annuncio) }}" class="rr-btn rr-btn--small">Modifica</a>
        @endcan
        
        @can('rinnova', $annuncio)
            @if ($reinvia)
                {{-- Richiesta scaduta: la reinvia al proprietario per altri giorni. La conferma è il riquadro di conferma.js --}}
                <form method="POST" action="{{ route('rentroom.annunci.rinnova', $annuncio) }}"
                      data-conferma-titolo="Reinviare la richiesta?"
                      data-conferma="La richiesta tornerà al proprietario dell'appartamento e resterà valida fino al {{ $nuovaScadenza->format('d/m/Y') }}."
                      data-conferma-etichetta="Reinvia">
                    @csrf
                    <button type="submit" class="rr-btn rr-btn--small rr-btn--primary"
                            title="Rimanda la richiesta al proprietario">
                        Reinvia
                    </button>
                </form>
            @elseif ($inScadenza)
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