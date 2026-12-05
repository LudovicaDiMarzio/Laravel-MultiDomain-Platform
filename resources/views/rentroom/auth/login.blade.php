<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accedi | RentRoom</title>

    {{-- CSS e JS tramite Vite: form-input.css è del componente condiviso, gli altri due sono di RentRoom --}}
    @vite([
        'resources/css/components/form-input.css',
        'resources/css/rentroom/styleAuth.css',
        'resources/js/rentroom/auth.js'
    ])

    <!-- Icone (boxicons): servono al componente form-input e all'occhio della password -->
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">

    <!-- Font -->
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
            <form action="{{ route('rentroom.login') }}" method="POST">
                {{-- Token CSRF: senza, Laravel rifiuta il form con errore 419 --}}
                @csrf

                <h2>Accedi</h2>

                {{-- Impostato da NewPasswordController dopo un reset riuscito --}}
                @if (session('status') === 'password-reset')
                    <p class="auth-stato">Password reimpostata. Ora puoi accedere con la nuova password.</p>
                @endif

                {{-- Gli errori di credenziali errate e di troppi tentativi arrivano sul campo "email" --}}
                <x-form-input
                    type="email"
                    name="email"
                    placeholder="Email"
                    icon="bx bx-envelope"
                    required="true"
                />

                {{-- Password in HTML esplicito: l'icona deve stare subito dopo l'input (vedi auth.js) --}}
                <div class="campo-input">
                    <input type="password" placeholder="Password" name="password" id="password" required>
                    <i class="bx bx-show toggle-password"></i>
                </div>
                @error('password')
                    <span class="msg-errore">{{ $message }}</span>
                @enderror

                <div class="auth-options">
                    <label for="remember">
                        <input type="checkbox" id="remember" name="remember"> Ricordami
                    </label>
                    <a href="{{ route('rentroom.password.request') }}">Hai dimenticato la password?</a>                    
                </div>

                <button class="auth-btn" type="submit">Accedi</button>

                <p class="auth-switch">
                    Non hai un account? <a href="{{ route('rentroom.register') }}">Registrati</a>
                </p>
                                
            </form>
        </div>

    </main>
</body>
</html>