{{-- Barra di navigazione del modulo. Le voci cambiano con il ruolo.
Usa $utenteLoggato, definito in layouts/layout.blade.php. 
(Nota: una vista inclusa eredita le variabili nella vista che la richiama).--}}
<header class="rr-navbar">

    <a href="{{ route('rentroom.home') }}" class="rr-logo">RentRoom</a>

    <nav class="rr-nav">
        @if ($utenteLoggato)

            <x-rentroom.nav-link route="rentroom.notifiche" icon="bx bx-bell">Notifiche</x-rentroom.nav-link>

            @if ($utenteLoggato->isStudente())
                <x-rentroom.nav-link route="rentroom.salvati" icon="bx bx-bookmark">Salvati</x-rentroom.nav-link>
            @else
                {{-- Gestisci: raggruppa le pagine di lavoro del proprietario --}}
                <details class="rr-dropdown">
                    <summary class="rr-nav-link">
                        <span class="rr-nav-link__text">Gestisci</span>
                        <i class="bx bx-chevron-down"></i>
                    </summary>
                    <div class="rr-dropdown__menu">
                        <x-rentroom.nav-link route="rentroom.appartamenti.index" icon="bx bx-building-house">I miei appartamenti</x-rentroom.nav-link>
                        <x-rentroom.nav-link route="rentroom.annunci.miei" icon="bx bx-list-ul">I miei annunci</x-rentroom.nav-link>
                        <x-rentroom.nav-link route="rentroom.approvazioni.index" icon="bx bx-check-circle">Da approvare</x-rentroom.nav-link>
                    </div>
                </details>
            @endif

            {{-- Annunci. Lo studente vede due pagine: gli alloggi disponibili (catalogo) e le richieste di chi cerca
                 casa. Il proprietario non usa il catalogo: ha solo le richieste degli studenti. --}}
            @if ($utenteLoggato->isStudente())
                <details class="rr-dropdown">
                    <summary class="rr-nav-link">
                        <span class="rr-nav-link__text">Annunci</span>
                        <i class="bx bx-chevron-down"></i>
                    </summary>
                    <div class="rr-dropdown__menu">
                        <x-rentroom.nav-link route="rentroom.annunci.index">Alloggi disponibili</x-rentroom.nav-link>
                        <x-rentroom.nav-link route="rentroom.richieste.index">Richieste degli studenti</x-rentroom.nav-link>
                    </div>
                </details>
            @else
                <x-rentroom.nav-link route="rentroom.richieste.index">Richieste degli studenti</x-rentroom.nav-link>
            @endif

            {{-- Il proprietario va direttamente al form dell'offerta; lo studente sceglie il tipo nel pop-up --}}
            @if ($utenteLoggato->isProprietario())
                <x-rentroom.nav-link route="rentroom.annunci.offerta.create" class="rr-nav-link--cta">Pubblica annuncio</x-rentroom.nav-link>
            @else
                <button type="button" class="rr-nav-link rr-nav-link--cta" data-apri-pubblica>Pubblica annuncio</button>
            @endif

            {{-- Menu utente: iniziali al posto dell'immagine del profilo, che arriverà più avanti --}}
            <details class="rr-dropdown">
                <summary class="rr-user">
                    <span class="rr-avatar">{{ Str::upper(Str::substr($utenteLoggato->nome, 0, 1).Str::substr($utenteLoggato->cognome, 0, 1)) }}</span>
                    <span class="rr-user__name">{{ $utenteLoggato->nome }}</span>
                    <i class="bx bx-chevron-down"></i>
                </summary>
                <div class="rr-dropdown__menu">
                    <x-rentroom.nav-link route="rentroom.annunci.miei">I miei annunci</x-rentroom.nav-link>
                    <x-rentroom.nav-link route="rentroom.profilo.index">Il mio profilo</x-rentroom.nav-link>

                    {{-- Il logout è una POST: serve un form con il token CSRF --}}
                    <form method="POST" action="{{ route('rentroom.logout') }}">
                        @csrf
                        <button type="submit" class="rr-nav-link">Esci</button>
                    </form>
                </div>
            </details>

        @else

            <button type="button" class="rr-nav-link" data-apri-pubblica>
                <i class="bx bx-plus-circle"></i><span class="rr-nav-link__text">Pubblica annuncio</span>
            </button>

            {{-- L'ospite vede solo il catalogo --}}
            <x-rentroom.nav-link route="rentroom.annunci.index">Annunci</x-rentroom.nav-link>

            <x-rentroom.nav-link route="rentroom.login" icon="bx bx-user-circle">Accedi</x-rentroom.nav-link>
            <x-rentroom.nav-link route="rentroom.register" class="rr-nav-link--cta">Registrati</x-rentroom.nav-link>

        @endif
    </nav>
</header>
