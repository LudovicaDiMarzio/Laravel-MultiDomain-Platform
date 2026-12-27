{{-- Elenco dei motivi per cui delle scelte di un form sono disabilitate (blocchi) o richiedono
     attenzione (avvisi). Si compone sul server, senza JavaScript: il form degli studenti riguarda un solo
     appartamento, quindi i motivi sono noti già al caricamento della pagina.
     I motivi arrivano già raggruppati per causa (ScelteAlloggio): una riga per causa, con le voci che riguarda. --}}
@props([
    'motivi',           // [['titoli' => [string, ...], 'tutte' => bool, 'conflitto' => ['messaggio => string, 'annunci' => [['id' => int, 'titolo' => string], ...]]], ...]
    'avviso' => false,  // true: avvisi non bloccanti (annunci di altri: nessun link e nessun nome, per riservatezza)
])

@if (count($motivi) > 0)
    <ul @class(['rr-motivi', 'rr-motivi--avviso' => $avviso])>
        @foreach ($motivi as $motivo)
            <li>
                {{-- Se la causa vale per tutte le voci del menu non si elencano: basta dirlo una volta --}}
                <strong>{{ $motivo['tutte'] ? trans('rentroom.scelte.in_tutte_le_scelte', [], 'it') : implode(', ', $motivo['titoli']) }}:</strong>
                {{ $motivo['conflitto']['messaggio'] }}
            
                @unless ($avviso)
                    {{-- Annunci dello studente: il link porta a "I miei annunci" evidenziandolo --}}
                    @foreach ($motivo['conflitto']['annunci'] as $annuncio)
                        <a href="{{ route('rentroom.annunci.miei', ['evidenzia' => $annuncio['id']]) }}#annuncio-{{ $annuncio['id'] }}">Vai all'annuncio «{{ $annuncio['titolo'] }}»</a>
                    @endforeach
                @endunless

            </li>
        @endforeach

        {{-- La conseguenza vale per tutti gli avvisi: si dice una volta sola, in fondo --}}
        @if ($avviso)
            <li><em>Il proprietario dovrà chiudere gli annunci in conflitto prima di poter approvare il tuo.</em></li>
        @endif

    </ul>
@endif
