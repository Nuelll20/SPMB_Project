<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:20,1');

    Route::get('/register', [RegisterController::class, 'index'])
        ->name('register');

    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('register.store');

    Route::view('/forgot-password', 'auth.forgot_pass')
        ->name('password.request');

    Route::post('/forgot-password', [LoginController::class, 'forgotPasswordNotice'])
        ->middleware('throttle:20,1')
        ->name('password.email');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout');