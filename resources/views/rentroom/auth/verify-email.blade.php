<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifica email | RentRoom</title>

    {{-- status-icon e alert-box sono i CSS dei componenti condivisi usati qui sotto --}}
    @vite([
        'resources/css/components/status-icon.css',
        'resources/css/components/alert-box.css',
        'resources/css/rentroom/styleAuth.css'
    ])

    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <main>

        <div class="auth-logo">
            <a href="{{ route('rentroom.home') }}">RentRoom</a>
        </div>

        <div class="auth-container auth-centro">

            <x-status-icon type="info" icon="bx bx-mail-send" />

            <h2>Controlla la tua email</h2>
            <p class="auth-testo">Abbiamo inviato un link di conferma a:</p>

            {{-- $utente arriva da EmailVerificationPromptController --}}
            <div class="auth-email">{{ $utente->email }}</div>

            <x-alert-box>
                Controlla anche la cartella <strong>Spam</strong> o <strong>Posta indesiderata</strong>
            </x-alert-box>

            {{-- Conferma mostrata dopo "Invia di nuovo" (la imposta EmailVerificationNotificationController) --}}
            @if (session('status') === 'verification-link-sent')
                <p class="auth-stato">Un nuovo link di verifica è stato inviato al tuo indirizzo email.</p>
            @endif

            <div class="auth-reinvio">
                <span>Non hai ricevuto nulla?</span>
                <form method="POST" action="{{ route('rentroom.verification.send') }}">
                    @csrf
                    <button type="submit" class="auth-link">Invia di nuovo</button>
                </form>
            </div>

            {{-- Il logout non richiede l'email verificata: chi ha sbagliato indirizzo può uscire --}}
            <form method="POST" action="{{ route('rentroom.logout') }}" class="auth-esci">
                @csrf
                <button type="submit" class="auth-link">Esci</button>
            </form>

        </div>

    </main>
</body>
</html>