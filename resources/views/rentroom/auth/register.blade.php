{{-- Importa le classi usate sotto, per scriverle senza il percorso completo --}}
@use('App\Models\RentRoom\Enums\RuoloUtente')
@use('App\Http\Requests\RentRoom\Auth\RegisterRequest')
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrati | RentRoom</title>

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
            <form action="{{ route('rentroom.register') }}" method="POST">
                @csrf

                <h2>Registrati</h2>

                <x-form-input name="nome" placeholder="Nome" icon="bx bx-user" required="true" />
                <x-form-input name="cognome" placeholder="Cognome" icon="bx bx-user" required="true" />

                {{-- Scelta del ruolo: un pulsante per ogni caso dell'enum RuoloUtente.
                     Sta prima dell'email perché dal ruolo dipende il dominio ammesso.
                     "required" sul primo radio basta per tutto il gruppo. --}}
                <p class="auth-label">Mi registro come</p>
                <div class="auth-ruolo">
                    @foreach (RuoloUtente::cases() as $ruolo)
                        <label>
                            <input type="radio" name="ruolo" value="{{ $ruolo->value }}"
                                   @checked(old('ruolo') === $ruolo->value)
                                   @if ($loop->first) required @endif>
                            <span>{{ ucfirst($ruolo->value) }}</span>
                        </label>
                    @endforeach
                </div>
                @error('ruolo')
                    <span class="msg-errore">{{ $message }}</span>
                @enderror

                {{-- Promemoria visibile solo se è selezionato "studente" (vedi styleAuth.css) --}}
                <p class="auth-hint">
                    Gli studenti devono usare l'email universitaria ({{ implode(' o ', RegisterRequest::DOMINI_STUDENTI) }}).
                </p>

                <x-form-input type="email" name="email" placeholder="Email" icon="bx bx-envelope" required="true" />
                <x-form-input type="tel" name="telefono" placeholder="Telefono (facoltativo)" icon="bx bx-phone" />

                {{-- La data è in HTML esplicito perché il componente non gestisce l'attributo "max":
                     il browser così non fa scegliere date che renderebbero minorenni.
                     Il controllo vero resta quello di RegisterRequest. --}}
                <label class="auth-label" for="data_nascita">Data di nascita</label>
                <div class="campo-input">
                    <input type="date" name="data_nascita" id="data_nascita"
                           value="{{ old('data_nascita') }}"
                           max="{{ now()->subYears(RegisterRequest::ETA_MINIMA)->toDateString() }}" required>
                </div>
                @error('data_nascita')
                    <span class="msg-errore">{{ $message }}</span>
                @enderror

                {{-- Le due password in HTML esplicito: l'icona deve stare subito dopo l'input (vedi auth.js).
                     L'errore di "conferma non coincide" arriva sul campo password. --}}
                <div class="campo-input">
                    <input type="password" placeholder="Password (almeno 8 caratteri)" name="password" id="password" minlength="8" required>
                    <i class="bx bx-show toggle-password"></i>
                </div>
                @error('password')
                    <span class="msg-errore">{{ $message }}</span>
                @enderror

                <div class="campo-input">
                    <input type="password" placeholder="Conferma password" name="password_confirmation" id="password_confirmation" required>
                    <i class="bx bx-show toggle-password"></i>
                </div>

                <button class="auth-btn" type="submit">Registrati</button>

                <p class="auth-switch">
                    Hai già un account? <a href="{{ route('rentroom.login') }}">Accedi</a>
                </p>
            </form>
        </div>

    </main>
</body>
</html>