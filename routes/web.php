<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\SeatSelectionController;
use App\Http\Controllers\ShowtimeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/movies/{slug}', [MovieController::class, 'show'])->name('movies.show');
Route::get('/showtimes/{showtime}/seats', [ShowtimeController::class, 'seats'])->name('showtimes.seats');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');

    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('admin')->group(function () {
        Route::get('/admin/dashboard', function () {
            return view('admin.placeholder');
        })->name('admin.dashboard');
    });

    Route::prefix('booking')->name('booking.')->group(function () {
        Route::get('/showtimes/{showtime}/seats', [SeatSelectionController::class, 'seats'])->name('seats');
        Route::get('/showtimes/{showtime}/checkout', [CheckoutController::class, 'show'])->name('checkout');
        Route::post('/showtimes/{showtime}/checkout', [CheckoutController::class, 'process'])->name('checkout.process');
        Route::get('/success/{code}', [CheckoutController::class, 'success'])->name('success');
        Route::get('/pending/{code}', [CheckoutController::class, 'pending'])->name('pending');
    });
});
