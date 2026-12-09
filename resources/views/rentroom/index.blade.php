    @extends('rentroom.layouts.layout')

    @section('title', 'Home | RentRoom')

    @section('pageCSS')
        @vite([
            'resources/css/rentroom/styleHome.css',
            'resources/js/rentroom/home.js'
        ])
    @endsection

    @section('content')
        
    {{-- ======================= PROPRIETARIO ======================= --}}
    @if ($utente?->isProprietario())

        <section class="rr-hero">
            <x-rentroom.pulsante route="rentroom.annunci.create" class="rr-btn--primary rr-btn--lg">
                Pubblica un annuncio
            </x-rentroom.pulsante>

            <p class="rr-hero__or">Oppure controlla chi sta cercando casa in questo momento…</p>
            <x-rentroom.pulsante route="rentroom.bacheche.cercasi" class="rr-btn--outline">
                Bacheca cercasi
            </x-rentroom.pulsante>
        </section>

        <section>
            <h2 class="rr-section-title">Annunci "cercasi alloggio" pubblicati di recente…</h2>

            @if ($ricerche->isEmpty())
                <p class="rr-empty">Nessuno sta cercando casa al momento.</p>
            @else
                {{-- Carosello: riga che scorre in orizzontale; le frecce sono gestite da home.js --}}
                <div class="rr-carousel" data-carosello>
                    <button type="button" class="rr-carousel__btn" data-direzione="-1" aria-label="Precedenti">
                        <i class="bx bx-chevron-left"></i>
                    </button>

                    <div class="rr-carousel__track" data-carosello-track>
                        @foreach ($ricerche as $annuncio)
                            <x-rentroom.ricerca-card :annuncio="$annuncio" />
                        @endforeach
                    </div>

                    <button type="button" class="rr-carousel__btn" data-direzione="1" aria-label="Successivi">
                        <i class="bx bx-chevron-right"></i>
                    </button>
                </div>
            @endif
        </section>

    {{-- ======================= OSPITE E STUDENTE ======================= --}}
    @else

        <section class="rr-hero">
            <x-rentroom.pulsante route="rentroom.annunci.create" class="rr-btn--primary rr-btn--lg">
                Pubblica un annuncio
            </x-rentroom.pulsante>

            <p class="rr-hero__or">oppure…</p>
            <h2 class="rr-hero__title">Cerca una sistemazione</h2>

            <x-rentroom.search-bar :poli="$poli" />

            @if ($utente)
                <x-rentroom.pulsante route="rentroom.annunci.index" class="rr-btn--outline">
                    Vedi tutti gli annunci
                </x-rentroom.pulsante>

                <p class="rr-hero__or">Oppure controlla chi sta cercando un coinquilino o un subentro in questo momento…</p>
                <x-rentroom.pulsante route="rentroom.bacheche.affittasi" class="rr-btn--outline">
                    Bacheca affittasi
                </x-rentroom.pulsante>
            @endif
        </section>

        {{-- Ospite: alloggi che si liberano a breve. Studente: offerte che possono interessare. --}}
        @php
            $titolo = $utente ? 'Offerte che possono interessarti...' : 'Alloggi che si liberano a breve...';
            $annunci = $utente ? $consigliate : $inArrivo;
        @endphp

        <section>
            <h2 class="rr-section-title">{{ $titolo }}</h2>

            @if ($annunci->isEmpty())
                <p class="rr-empty">Nessun annuncio al momento.</p>
            @else
                <div class="rr-grid">
                    @foreach ($annunci as $annuncio)
                        <x-rentroom.annuncio-card :annuncio="$annuncio" />
                    @endforeach
                </div>
            @endif
        </section>

    @endif

    @endsection


