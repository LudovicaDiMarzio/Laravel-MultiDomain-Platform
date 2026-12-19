<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'RentRoom')</title>

    {{-- CSS e JS del layout, gestiti da Vite --}}
    @vite([
        'resources/css/rentroom/styleLayout.css',
        'resources/js/rentroom/layout.js',
        'resources/css/rentroom/styleComponenti.css',
        'resources/css/rentroom/styleModale.css',
        'resources/js/rentroom/modale.js',
        'resources/js/rentroom/conferma.js'
    ])

    {{-- CSS specifico della pagina (facoltativo): la pagina lo definisce con @section('pageCSS') --}}
    @yield('pageCSS')

    <!-- Icone (boxicons) e font -->
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
</head>

<body>
    {{-- Utente loggato sul guard del modulo (null per un ospite): lo usano anche i file inclusi --}}
    @php $utenteLoggato = auth('rentroom')->user(); @endphp

    @include('rentroom.layouts.navbar')

    {{-- Conferma mostrata dopo il click sul link di verifica email (VerifyEmailController) --}}
    @if (request('verified'))
        <div class="rr-banner rr-banner--ok">Email verificata, grazie!</div>
    @endif

    {{-- Conferma di un'azione (salvato, eliminato, ...), impostata dal controller con ->with('messaggio', ...) --}}
    @if (session('messaggio'))
        <div class="rr-banner rr-banner--ok">{{ session('messaggio') }}</div>
    @endif

    {{-- Avviso di errore o blocco operativo, impostato dal controller con ->with('errore', ...) --}}
    @if (session('errore'))
        <div class="rr-banner">{{ session('errore') }}</div>
    @endif

    {{-- Avviso per chi è loggato ma non ha ancora verificato l'email --}}
    @if ($utenteLoggato && ! $utenteLoggato->hasVerifiedEmail())
        <div class="rr-banner">
            Verifica il tuo indirizzo email per usare tutte le funzioni.
            <a href="{{ route('rentroom.verification.notice') }}">Verifica ora</a>
        </div>
    @endif

    <main class="rr-content">
        @yield('content')
    </main>

    <footer class="rr-footer">
        <a href="https://www.univaq.it" target="_blank" rel="noopener" class="rr-footer__univaq">
            <img src="{{ asset('img/UnivaqLogo.png') }}" alt="Logo Università degli Studi dell'Aquila">
        </a>

        <div class="rr-footer__center">
            <a href="{{ route('rentroom.home') }}" class="rr-footer__brand">RentRoom</a>
            <nav class="rr-footer__links">
                <a href="{{ route('dashboard') }}">Portale App UNIVAQ</a>
            </nav>
        </div>
    </footer>

    {{-- Pop-up "Pubblica un annuncio": per gli ospiti e per gli studenti --}}
    @unless ($utenteLoggato?->isProprietario())
        <x-rentroom.modale-pubblica />
    @endunless

    <x-rentroom.dialog-conferma /> {{-- Capire dove va messa questa riga (non credo qui) --}}
</body>
</html>