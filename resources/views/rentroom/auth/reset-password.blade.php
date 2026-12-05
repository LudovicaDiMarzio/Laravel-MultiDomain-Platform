<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuova password | RentRoom</title>

    @vite([
        'resources/css/components/form-input.css',
        'resources/css/rentroom/styleAuth.css',
        'resources/js/rentroom/auth.js'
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
            <form action="{{ route('rentroom.password.store') }}" method="POST">
                @csrf

                <h2>Nuova password</h2>
                <p class="auth-testo">Scegli la nuova password per <strong>{{ $email }}</strong>.</p>

                {{-- Token ed email arrivano dal link e viaggiano nascosti: servono al broker
                     per riconoscere la richiesta. Non sono modificabili dall'utente. --}}
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ old('email', $email) }}">

                {{-- Errore generale (link non valido o scaduto): non è legato a un campo --}}
                @if ($errors->has('email') || $errors->has('token'))
                    <p class="auth-errore">{{ $errors->first('email') ?: $errors->first('token') }}</p>
                @endif

                <div class="campo-input">
                    <input type="password" placeholder="Nuova password (almeno 8 caratteri)" name="password" id="password" minlength="8" required>
                    <i class="bx bx-show toggle-password"></i>
                </div>
                @error('password')
                    <span class="msg-errore">{{ $message }}</span>
                @enderror

                <div class="campo-input">
                    <input type="password" placeholder="Conferma nuova password" name="password_confirmation" id="password_confirmation" required>
                    <i class="bx bx-show toggle-password"></i>
                </div>

                <button class="auth-btn" type="submit">Reimposta password</button>

                <p class="auth-switch">
                    <a href="{{ route('rentroom.login') }}">Torna al login</a>
                </p>
            </form>
        </div>

    </main>
</body>
</html>