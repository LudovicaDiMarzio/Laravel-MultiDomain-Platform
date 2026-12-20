{{-- Elenco dei motivi per cui delle scelte di un form sono disabilitate (blocchi) o richiedono
     attenzione (avvisi). Si compone sul server, senza JavaScript: il form degli studenti riguarda un solo
     appartamento, quindi i motivi sono noti già al caricamento della pagina. --}}
@props([
    'motivi',           // [['titolo' => string, 'conflitto' => ['messaggio' => string, 'annunci' => [['id' => int, 'titolo' => string], ...]]], ...]
    'avviso' => false,  // true: avvisi non bloccanti (annunci di altri: nessun link e nessun nome, per riservatezza)
])

@if (count($motivi) > 0)
    <ul @class(['rr-motivi', 'rr-motivi--avviso' => $avviso])>
        @foreach ($motivi as $motivo)
            <li>
                <strong>{{ $motivo['titolo'] }}:</strong> {{ $motivo['conflitto']['messaggio'] }}

                @if ($avviso)
                    Il proprietario dovrà chiudere l'annuncio in conflitto prima di poter approvare il tuo.
                @else
                    {{-- Annunci dello studente: il link porta a "I miei annunci" evidenziandolo --}}
                    @foreach ($motivo['conflitto']['annunci'] as $annuncio)
                        <a href="{{ route('rentroom.annunci.miei', ['evidenzia' => $annuncio['id']]) }}#annuncio-{{ $annuncio['id'] }}">Vai all'annuncio «{{ $annuncio['titolo'] }}»</a>
                    @endforeach
                @endif
            </li>
        @endforeach
    </ul>
@endif
