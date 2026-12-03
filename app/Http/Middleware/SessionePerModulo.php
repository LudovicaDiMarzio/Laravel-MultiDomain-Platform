<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dà a ciascun modulo della piattaforma un cookie di sessione proprio.
 *
 * Se il primo segmento dell'URL è il prefisso di un modulo elencato in MODULI,
 * cambia il nome del cookie di sessione aggiungendo il nome del modulo. Il browser
 * conserva così sessioni distinte, con token CSRF, messaggi flash, URL di ritorno
 * dopo il login e scadenza indipendenti: il logout di un modulo non tocca gli altri.
 *
 * Deve essere eseguito PRIMA di StartSession, che legge la configurazione della
 * sessione: per questo è registrato in testa al gruppo "web" (vedi bootstrap/app.php).
 *
 * I moduli non elencati (es. Studyroom) continuano a usare il cookie predefinito.
 */
class SessionePerModulo
{
    /**
     * Moduli con cookie di sessione dedicato.
     *
     * Ogni voce è il PRIMO segmento dell'URL del modulo, cioè il prefisso delle sue
     * rotte: per RentRoom, "rentroom" in /rentroom/login.
     *
     * COME AGGIUNGERE IL TUO MODULO: scrivi qui il suo prefisso URL, una voce per
     * riga. Il prefisso deve essere esattamente quello usato in Route::prefix() del
     * tuo file di rotte. Se vuoi che il tuo modulo continui a usare il cookie
     * predefinito, non aggiungere nulla.
     * Nota: aggiungere un modulo già in uso fa rifare il login ai suoi utenti,
     * perché il nome del cookie cambia.
     */
    private const MODULI = [
        'rentroom',
        // QUI AGGIUNGI IL PREFISSO URL DEL TUO MODULO
    ];

    /**
     * Imposta il cookie di sessione dedicato se l'URL appartiene a un modulo elencato.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Primo segmento del percorso, cioè il prefisso del modulo: per /rentroom e per
        // qualsiasi pagina sotto /rentroom/... vale "rentroom". Vale null per la home (/).
        $modulo = $request->segment(1);

        if (in_array($modulo, self::MODULI, true)) {
            // Si parte dal nome predefinito (es. "laravel-session") e si aggiunge il
            // modulo: resta il prefisso dell'applicazione, quindi niente collisioni con
            // altri progetti su localhost. finish() aggiunge il suffisso una sola volta,
            // anche se il middleware dovesse girare due volte (es. nei test).
            config(['session.cookie' => Str::finish(config('session.cookie'), '-'.$modulo)]);
        }

        return $next($request);
    }
}