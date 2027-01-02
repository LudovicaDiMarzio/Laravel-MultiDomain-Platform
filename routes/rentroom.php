<?php

use App\Http\Controllers\RentRoom\AnnuncioStudenteController;
use App\Http\Controllers\RentRoom\CatalogoController;
use App\Http\Controllers\RentRoom\Auth\AuthenticatedSessionController;
use App\Http\Controllers\RentRoom\HomeController;
use App\Http\Controllers\RentRoom\Auth\RegisteredUserController;
use App\Http\Controllers\RentRoom\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\RentRoom\Auth\EmailVerificationPromptController;
use App\Http\Controllers\RentRoom\Auth\VerifyEmailController;
use App\Http\Controllers\RentRoom\Auth\NewPasswordController;
use App\Http\Controllers\RentRoom\Auth\PasswordResetLinkController;
use App\Http\Controllers\RentRoom\AppartamentoController;
use App\Http\Controllers\RentRoom\ApprovazioneAnnunciController;
use App\Http\Controllers\RentRoom\MieiAnnunciController;
use App\Http\Controllers\RentRoom\OffertaAlloggioController;
use App\Http\Controllers\RentRoom\RichiesteController;
use App\Http\Middleware\RicordaProvenienzaForm;
use Illuminate\Support\Facades\Route;

// Tutte le rotte del modulo RentRoom
Route::prefix('rentroom')->name('rentroom.')->group(function () {

    // Rotta principale del modulo RentRoom (risponde a /rentroom)
    Route::get('/', [HomeController::class, 'index'])->name('home');

    // Catalogo degli alloggi: pubblico (ospiti e studenti; i proprietari vengono mandati alle richieste).
    // Non è in un gruppo "auth": il permesso (AnnuncioPolicy::vedeCatalogo) lo controlla il controller.
    Route::get('annunci', [CatalogoController::class, 'index'])->name('annunci.index');

    // Dettaglio di un annuncio con alloggio: pubblico anche questo (gli ospiti vedono una versione ridotta).
    // whereNumber: {annuncio} accetta solo cifre, così non si confonde con le rotte "annunci/nuovo/..." e non
    // risponde ad indirizzi senza senso. Il permesso (AnnuncioPolicy::vedi) lo controlla il controller.
    Route::get('annunci/{annuncio}', [CatalogoController::class, 'show'])
        ->whereNumber('annuncio')
        ->name('annunci.show');

    // Ospiti: accessibili solo a chi NON è autenticato.
    // Se in futuro si aggiunge il guard dell'amministatore, va elencato qui: guest:rentroom,amministratore
    Route::middleware('guest:rentroom')->group(function () {
        // Form di login
        Route::get('login', [AuthenticatedSessionController::class, 'create'])
            ->name('login');

        // Invio del form di login
        Route::post('login', [AuthenticatedSessionController::class, 'store']);

        // Form di registrazione
        Route::get('register', [RegisteredUserController::class, 'create'])->name('register');

        // Invio del form di registrazione
        Route::post('register', [RegisteredUserController::class, 'store']);

        // Password dimenticata: richiesta del link per mail e scelta della nuova password.
        // I nomi diventano rentroom.password.* e sono quelli usati dalla notifica ReimpostaPassword.
        Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
        Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
        Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
        Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
    });

    // Autenticati (anche se l'email non è ancora verificata).
    // Il logout sta qui e non nel gruppo "verified", così chi non ha ancora verificato può uscire.
    Route::middleware('auth:rentroom')->group(function () {

        // Verifica email: pagina di avviso, link firmato ricevuto per mail, reinvio del link.
        Route::get('verify-email', EmailVerificationPromptController::class)->name('verification.notice');

        // "signed" rifiuta i link manomessi o scaduti; "throttle:6,1" limita a 6 richieste al minuto.
        Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
            ->middleware(['signed', 'throttle:6,1'])
            ->name('verification.verify');

        Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('verification.send');

        Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    });

    // Autenticati E con email verificata. Il parametro di "verified" è la rotta a cui
    // mandare chi non ha ancora verificato. Qui andranno le pagine protette del modulo.
    Route::middleware(['auth:rentroom', 'verified:rentroom.verification.notice'])->group(function () {
        // Appartamenti inseriti dall'utente: elenco, creazione, modifica, eliminazione.
        // Nota: "parameters" chiama {appartamento} il parametro (invece di {appartamenti}): così
        // Laravel lo associa da solo al Model Appartamento (route model binding).
        Route::resource('appartamenti', AppartamentoController::class)
            ->except('show')
            ->parameters(['appartamenti' => 'appartamento']);

        // ---- Pubblicare un annuncio. I form (GET) ricordano da dove si arriva, per il pulsante "Annulla".

        // Offerta di un alloggio: solo proprietari (Policy creaOfferta).
        Route::get('annunci/nuovo/offerta', [OffertaAlloggioController::class, 'create'])
            ->middleware(RicordaProvenienzaForm::class)
            ->name('annunci.offerta.create');
        Route::post('annunci/nuovo/offerta', [OffertaAlloggioController::class, 'store'])->name('annunci.offerta.store');

        // Cercasi alloggio, cercasi coinquilino e subentro: solo studenti. {tipo} = cercasi | coinquilino | subentro.
        // Le rotte hanno un limite di richieste: da qui passa la verifica del codice appartamento.
        // Nota: se viene superato il numero massimo di richieste per la rotta, Laravel risponde
        // con un errore HTTP 429 - Too Many Requests; trascorso l'intervallo di tempo previsto, le
        // richieste tornano disponibili.
        Route::get('annunci/nuovo/{tipo}', [AnnuncioStudenteController::class, 'create'])
            ->where('tipo', 'cercasi|coinquilino|subentro')
            ->middleware(['throttle:20,1', RicordaProvenienzaForm::class]) // 20 = richieste massime, 1 = intervallo in minuti.
            ->name('annunci.studente.create');
        Route::post('annunci/nuovo/{tipo}', [AnnuncioStudenteController::class, 'store'])
            ->where('tipo', 'cercasi|coinquilino|subentro')
            ->middleware('throttle:20,1')
            ->name('annunci.studente.store');

        // ---- Gestire i propri annunci ("I miei annunci"): studenti e proprietari, ognuno i suoi.
        // Nota: il nome rentroom.annunci.index resta libero per il catalogo pubblico.
        // I permessi sono nelle Policy (can: nel controller): "chiudi" vale anche per il proprietario
        // dell'appartamento, che chiude gli annunci degli studenti dalla pagina delle approvazioni.
        Route::get('i-miei-annunci', [MieiAnnunciController::class, 'index'])->name('annunci.miei');
        Route::get('annunci/{annuncio}/modifica', [MieiAnnunciController::class, 'modifica'])->name('annunci.modifica');
        Route::put('annunci/{annuncio}', [MieiAnnunciController::class, 'aggiorna'])->name('annunci.aggiorna');
        Route::post('annunci/{annuncio}/chiudi', [MieiAnnunciController::class, 'chiudi'])->name('annunci.chiudi');
        Route::post('annunci/{annuncio}/rinnova', [MieiAnnunciController::class, 'rinnova'])->name('annunci.rinnova');

        // ---- Approvazione degli annunci degli studenti (coinquilino e subentro): solo proprietari.
        Route::get('approvazioni', [ApprovazioneAnnunciController::class, 'index'])->name('approvazioni.index');
        Route::post('annunci/{annuncio}/approva', [ApprovazioneAnnunciController::class, 'approva'])->name('annunci.approva');
        Route::post('annunci/{annuncio}/rifiuta', [ApprovazioneAnnunciController::class, 'rifiuta'])->name('annunci.rifiuta');

        // ---- Bacheca delle richieste degli studenti: studenti e proprietari (policy vedeRichieste).
        Route::get('richieste', [RichiesteController::class, 'index'])->name('richieste.index');
    });

});