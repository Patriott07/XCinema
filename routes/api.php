<?php

use App\Http\Controllers\SeatSelectionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'throttle:5,1'])->group(function () {
    Route::prefix('showtimes/{showtime}')->name('api.showtimes.')->group(function () {
        Route::post('lock-seats', [SeatSelectionController::class, 'lockSeats'])->name('lock');
        Route::post('release-seats', [SeatSelectionController::class, 'releaseSeats'])->name('release');
    });
});
