<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CardGameController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SkyRushController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware('guest')->group(function () {
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', RegisterController::class)->middleware('throttle:10,1');

    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1');

    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'send'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/wallet', [WalletController::class, 'show'])->name('wallet');
    Route::post('/wallet/daily', [WalletController::class, 'claimDaily'])->middleware('throttle:10,1')->name('wallet.daily');

    Route::controller(SkyRushController::class)->prefix('games/sky-rush')->name('games.sky-rush')->group(function () {
        Route::get('/', 'show');
        Route::post('/', 'start')->middleware('throttle:60,1')->name('.start');
        Route::get('/{round}', 'status')->whereNumber('round')->middleware('throttle:240,1,status')->name('.status');
        Route::post('/{round}/cash-out', 'cashOut')->whereNumber('round')->middleware('throttle:120,1,cash-out')->name('.cash-out');
    });

    Route::controller(CardGameController::class)->prefix('games/{game}')->whereIn('game', ['teen-patti', 'rummy'])->name('games.cards')->group(function () {
        Route::get('/', 'show');
        Route::post('/', 'start')->middleware('throttle:60,1')->name('.start');
        Route::post('/play', 'play')->middleware('throttle:120,1,play')->name('.play');
    });
});
