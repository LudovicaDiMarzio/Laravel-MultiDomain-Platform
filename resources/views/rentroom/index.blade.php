<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>RentRoom - UniVAQ</title>
</head>
<body>
    <h1>Modulo RentRoom attivo</h1>
    <p>Il collegamento con la piattaforma multi-dominio funziona.</p>

    {{-- Provvisorio: serve a provare login e logout, verrà sostituito dal layout del modulo --}}
    @if ($utente)
        <p>Accesso eseguito come {{ $utente->nome }} {{ $utente->cognome }} ({{ $utente->ruolo->value }}).</p>

         @if (request('verified'))
            <p>Email verificata, grazie!</p>
        @endif

        @unless ($utente->hasVerifiedEmail())
            <p>Email non ancora verificata. <a href="{{ route('rentroom.verification.notice') }}">Verifica ora</a></p>
        @endunless

        {{-- Il logout è una POST: serve un form con il token CSRF --}}
        <form action="{{ route('rentroom.logout') }}" method="POST">
            @csrf
            <button type="submit">Esci</button>
        </form>
    @else
        <p><a href="{{ route('rentroom.login') }}">Accedi</a></p>
    @endif
</body>
</html>