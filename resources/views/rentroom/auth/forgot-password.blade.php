<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password dimenticata | RentRoom</title>

    @vite([
        'resources/css/components/form-input.css',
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

        <div class="auth-container">
            <form action="{{ route('rentroom.password.email') }}" method="POST">
                @csrf

                <h2>Password dimenticata?</h2>
                <p class="auth-testo">
                    Nessun problema. Inserisci la tua email: se corrisponde a un account,
                    ti invieremo un link per sceglierne una nuova.
                </p>

                {{-- Conferma impostata da PasswordResetLinkController. Il testo non dice se
                     l'indirizzo esiste: è voluto, vedi il commento nel controller. --}}
                @if (session('status') === 'reset-link-sent')
                    <p class="auth-stato">
                        Se l'indirizzo è registrato, riceverai a breve un'email con il link. Controlla anche lo spam.
                    </p>
                @endif

                <x-form-input type="email" name="email" placeholder="Email" icon="bx bx-envelope" required="true" />

                <button class="auth-btn" type="submit">Invia il link</button>

                <p class="auth-switch">
                    <a href="{{ route('rentroom.login') }}">Torna al login</a>
                </p>
            </form>
        </div>

    </main>
</body>
</html>