{{-- Dettaglio di un annuncio con alloggio (offerta, ricerca coinquilino, subentro): una sola pagina per i tre tipi.
     Gli ospiti la vedono senza indirizzo e mappa (il controller non li passa nemmeno: vedi CatalogoController::show()).
     Se l'annuncio non è attivo, qui arrivano solo l'autore e il proprietario dell'appartamento (AnnuncioPolicy::vedi()).
     Variabili: $annuncio (con autore e appartamento.stanze), $utente (null per un ospite), $vicinanza, $tornaA. --}}
@extends('rentroom.layouts.layout')

@use('App\Models\RentRoom\Enums\TipoAnnuncio')
@use('App\Models\RentRoom\Enums\TipologiaAlloggio')

@php
    $appartamento = $annuncio->appartamento;
    $autore = $annuncio->autore;
    $stanze = $appartamento->stanze;

    // Gli ospiti vedono solo città e zona; i registrati anche l'indirizzo.
    $luogo = collect([$utente ? $appartamento->indirizzo : null, $appartamento->citta, $appartamento->zona])
        ->filter()->implode(' · ');

    $nomeAutore = $autore->nome.' '.$autore->cognome;
    $iniziali = Str::upper(Str::substr($autore->nome, 0, 1).Str::substr($autore->cognome, 0, 1));
    $ruoloAutore = $autore->isProprietario() ? 'Proprietario' : 'Studente';

    // Dati dell'alloggio: chi non ha un valore (es. superficie non indicata) non compare.
    // I coinquilini presenti sono facoltativi: si mostrano solo se chi ha pubblicato li ha indicati.
    $fatti = collect([
        ['icona' => 'bx-door-open', 'etichetta' => 'Stanze', 'valore' => $stanze->count()],
        ['icona' => 'bx-bed', 'etichetta' => 'Posti letto', 'valore' => $stanze->sum('posti_letto')],
        ['icona' => 'bx-bath', 'etichetta' => 'Bagni', 'valore' => $appartamento->numero_bagni],
        ['icona' => 'bx-ruler', 'etichetta' => 'Superficie', 'valore' => $appartamento->superficie !== null ? $appartamento->superficie.' m²' : null],
        ['icona' => 'bx-group', 'etichetta' => 'Coinquilini presenti', 'valore' => $annuncio->coinquilini_presenti],
    ])->filter(fn (array $fatto) => $fatto['valore'] !== null);

    // Nel subentro la data è quella in cui lo studente lascia il posto.
    $etichettaDisponibilita = $annuncio->tipo === TipoAnnuncio::Subentro ? 'Subentro' : 'Disponibilità';

    // Carbon usa la lingua dell'applicazione (inglese): qui serve l'italiano, quindi ->locale('it').
    $disponibilita = $annuncio->isDisponibileSubito()
        ? 'Immediata'
        : 'Dal '.$annuncio->disponibile_dal->locale('it')->translatedFormat('j F Y');
@endphp

@section('title', $annuncio->titolo.' | RentRoom')

@section('pageCSS')
    @vite(['resources/css/rentroom/styleAnnunci.css'])
@endsection

@section('content')

<div class="rr-dettaglio">

    <a href="{{ $tornaA }}" class="rr-dettaglio__torna">
        <i class="bx bx-chevron-left"></i> Torna agli annunci
    </a>

    {{-- Annuncio non attivo: lo vede solo chi ne ha il permesso, quindi gli si spiega perché non è nel catalogo --}}
    @unless ($annuncio->isAttivo())
        <div class="rr-dettaglio__avviso" role="status">
            <x-rentroom.stato-annuncio :annuncio="$annuncio" />
            Questo annuncio non è visibile agli altri utenti: lo vedono solo l'autore e il proprietario dell'appartamento.
        </div>
    @endunless

    @unless ($utente)
        <div class="rr-dettaglio__avviso" role="note">
            <i class="bx bx-lock-alt"></i>
            Stai guardando l'annuncio come ospite: indirizzo, mappa e contatto si vedono dopo l'accesso.
        </div>
    @endunless

    <div class="rr-dettaglio__layout">

        {{-- ===================== Colonna principale ===================== --}}
        <div class="rr-dettaglio__principale">

            <header class="rr-dettaglio__intestazione">
                {{-- Tre tag diversi per aspetto e ognuno con il suo titoletto, per capire cosa indica --}}
                <div class="rr-dettaglio__tag">
                    <span class="rr-dettaglio__etichettato">
                        Tipo di annuncio:
                        <span class="rr-chip rr-chip--pieno">{{ $annuncio->tipo->etichetta() }}</span>
                    </span>

                    @if ($annuncio->tipologia)
                        <span class="rr-dettaglio__etichettato">
                            Tipologia alloggio:
                            <span class="rr-chip rr-chip--cerca">{{ $annuncio->tipologia->etichetta() }}</span>
                        </span>
                    @endif

                    <span class="rr-dettaglio__etichettato">
                        Pubblicato da:
                        <span class="rr-chip"><i class="bx bx-user"></i>{{ $ruoloAutore }}</span>
                    </span>
                </div>

                <h1 class="rr-dettaglio__titolo">{{ $annuncio->titolo }}</h1>
                <p class="rr-dettaglio__luogo"><i class="bx bx-map"></i>{{ $luogo }}</p>
            </header>

            {{-- Segnaposto delle foto: arriveranno più avanti --}}
            <div class="rr-dettaglio__foto" aria-hidden="true">
                <div>Foto in arrivo</div>
                <div></div>
                <div></div>
            </div>

            <section class="rr-dettaglio__sezione" aria-labelledby="dettaglio-descrizione">
                <h2 id="dettaglio-descrizione">Descrizione</h2>

                @if ($annuncio->descrizione)
                    <p class="rr-dettaglio__testo">{{ $annuncio->descrizione }}</p>
                @else
                    <p class="rr-dettaglio__testo rr-dettaglio__vuoto">Nessuna descrizione</p>
                @endif
            </section>

            <section class="rr-dettaglio__sezione" aria-labelledby="dettaglio-alloggio">
                <h2 id="dettaglio-alloggio">L'alloggio</h2>

                <dl class="rr-dettaglio__fatti">
                    @foreach ($fatti as $fatto)
                        <div class="rr-dettaglio__fatto">
                            <dt><i class="bx {{ $fatto['icona'] }}"></i> {{ $fatto['etichetta'] }}</dt>
                            <dd>{{ $fatto['valore'] }}</dd>
                        </div>
                    @endforeach
                </dl>

                {{-- La descrizione dell'appartamento è un'altra cosa rispetto a quella dell'annuncio --}}
                @if ($appartamento->descrizione)
                    <h3>Sull'appartamento</h3>
                    <p class="rr-dettaglio__testo">{{ $appartamento->descrizione }}</p>
                @endif

                <h3>Le stanze dell'appartamento</h3>
                <ul class="rr-dettaglio__stanze">
                    @foreach ($stanze as $stanza)
                        {{-- La stanza offerta (o quella del posto letto) si evidenzia; (int) perché gli id potrebbero arrivare come testo --}}
                        @php $inAffitto = (int) $annuncio->stanza_id === (int) $stanza->id; @endphp

                        <li @class(['rr-dettaglio__stanza', 'rr-dettaglio__stanza--evidenziata' => $inAffitto])>
                            <span class="rr-dettaglio__stanza-nome">{{ $stanza->nome }}</span>
                            <span class="rr-dettaglio__stanza-dati">
                                @if ($inAffitto)
                                    <strong class="rr-dettaglio__stanza-nota">
                                        {{ $annuncio->tipologia === TipologiaAlloggio::PostoLetto ? 'Posto letto in questa stanza' : 'Stanza in affitto' }}
                                    </strong>
                                @endif
                                {{ $stanza->posti_letto }} {{ $stanza->posti_letto === 1 ? 'posto letto' : 'posti letto' }}
                                @if ($stanza->superficie) · {{ $stanza->superficie }} m² @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="rr-dettaglio__sezione" aria-labelledby="dettaglio-dove">
                <h2 id="dettaglio-dove">Dove si trova</h2>

                <p class="rr-dettaglio__indirizzo">{{ $luogo }}</p>

                @if ($utente)
                    {{-- Mappa di sola lettura: la disegna mappa.js (lo carica layout.js per [data-mappa-vista]) --}}
                    <div class="rr-mappa" data-mappa-vista
                         data-lat="{{ $appartamento->latitudine }}" data-lng="{{ $appartamento->longitudine }}"
                         role="group" aria-label="Mappa con la posizione dell'appartamento"></div>
                    <noscript><small class="rr-field__error">Per vedere la mappa serve JavaScript.</small></noscript>
                @else
                    {{-- Ospite: niente coordinate nella pagina, solo l'invito ad accedere --}}
                    <div class="rr-mappa-bloccata">
                        <i class="bx bx-lock-alt"></i>
                        <p>Indirizzo e mappa sono visibili agli utenti registrati.</p>
                        <div class="rr-mappa-bloccata__azioni">
                            <a href="{{ route('rentroom.login') }}" class="rr-btn rr-btn--primary rr-btn--small">Accedi</a>
                            <a href="{{ route('rentroom.register') }}" class="rr-btn rr-btn--small">Registrati</a>
                        </div>
                    </div>
                @endif

                {{-- Non tutti gli appartamenti sono vicini ad un polo: in quel caso $vicinanza è null e la riga non compare --}}
                @if ($vicinanza)
                    <p class="rr-dettaglio__vicino">
                        Vicino all'università:
                        <span class="rr-chip rr-chip--polo">
                            <i class="bx bx-map"></i>
                            a {{ number_format($vicinanza['km'], 1, ',', '.') }} km dal {{ $vicinanza['polo']->nome }}
                        </span>
                    </p>
                @endif
            </section>
        </div>

        {{-- ===================== Colonna laterale (resta in vista mentre si scorre) ===================== --}}
        <aside class="rr-dettaglio__laterale">

            <div class="rr-dettaglio__scheda">
                <h2 class="rr-dettaglio__titoletto">Riepilogo</h2>

                @if ($annuncio->prezzo_mensile !== null)
                    <p class="rr-dettaglio__prezzo">
                        € {{ number_format($annuncio->prezzo_mensile, 0, ',', '.') }}
                        <small>/ mese @if ($annuncio->tipologia === TipologiaAlloggio::PostoLetto) · a posto letto @endif</small>
                    </p>

                    @if ($annuncio->spese_incluse !== null)
                        <p @class(['rr-dettaglio__spese', 'rr-dettaglio__spese--no' => ! $annuncio->spese_incluse])>
                            {{ $annuncio->spese_incluse ? 'Spese incluse' : 'Spese non incluse' }}
                        </p>
                    @endif
                @endif

                <dl class="rr-dettaglio__dati">
                    @if ($annuncio->deposito_cauzionale !== null)
                        <div>
                            <dt>Deposito cauzionale</dt>
                            <dd>€ {{ number_format($annuncio->deposito_cauzionale, 0, ',', '.') }}</dd>
                        </div>
                    @endif

                    <div>
                        <dt>{{ $etichettaDisponibilita }}</dt>
                        <dd>{{ $disponibilita }}</dd>
                    </div>

                    @if ($annuncio->tipologia)
                        <div>
                            <dt>Tipologia</dt>
                            <dd>{{ $annuncio->tipologia->etichetta() }}</dd>
                        </div>
                    @endif
                </dl>

                {{-- Il modo di contattare chi pubblica non è ancora deciso: il pulsante resta, disattivato --}}
                <button type="button" class="rr-btn rr-dettaglio__contatta" disabled>Contatta</button>
            </div>

            <div class="rr-dettaglio__scheda">
                <h2 class="rr-dettaglio__titoletto">Autore dell'annuncio</h2>

                <div class="rr-dettaglio__autore">
                    <span class="rr-avatar" aria-hidden="true">{{ $iniziali }}</span>
                    <div>
                        <strong>{{ $nomeAutore }}</strong>
                        <span>{{ $ruoloAutore }}</span>
                    </div>
                </div>

                <p class="rr-dettaglio__nota">Pubblicato {{ $annuncio->created_at->locale('it')->diffForHumans() }}</p>

                {{-- La scadenza dice "valido fino al" solo per un annuncio attivo: per uno in approvazione è il termine di risposta del proprietario --}}
                @if ($annuncio->isAttivo() && $annuncio->scade_il)
                    <p class="rr-dettaglio__nota">Valido fino al {{ $annuncio->scade_il->format('d/m/Y') }}</p>
                @endif
            </div>
        </aside>
    </div>
</div>

@endsection
