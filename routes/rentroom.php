<?php

use App\Http\Controllers\RentRoom\Auth\AuthenticatedSessionController;
use App\Http\Controllers\RentRoom\HomeController;
use App\Http\Controllers\RentRoom\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

// Tutte le rotte del modulo RentRoom
Route::prefix('rentroom')->name('rentroom.')->group(function () {

    // Rotta principale del modulo RentRoom (risponde a /rentroom)
    Route::get('/', [HomeController::class, 'index'])->name('home');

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
    });

    // Autenticati. Il logout sta qui e non nel gruppo "verified" che aggiungeremo
    // con la verifica email, così chi non ha ancora verificato può comunque uscire.
    Route::middleware('auth:rentroom')->group(function () {
        // Logout
        Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
            ->name('logout');
    });

});