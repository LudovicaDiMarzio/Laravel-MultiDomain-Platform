<?php

use App\Http\Controllers\RentRoom\HomeController;
use Illuminate\Support\Facades\Route;

// Tutte le rotte del modulo RentRoom
Route::prefix('rentroom')->name('rentroom.')->group(function () {

    // Rotta principale del modulo RentRoom (risponde a /rentroom)
    Route::get('/', [HomeController::class, 'index'])->name('home');

});