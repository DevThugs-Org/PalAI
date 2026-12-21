<?php

use App\Http\Controllers\Shared\AuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::view('login', 'auth.login')->name('login');
    Route::view('register', 'auth.register')->name('register');
    Route::view('forgot-password', 'auth.forgot')->name('password.request');
    Route::get('reset-password/{token}', fn (string $token) => view('auth.reset', compact('token')))->name('password.reset');
    Route::middleware('throttle:5,1')->group(function () {
        Route::post('login', 'login')->name('login.store');
        Route::post('register', 'register')->name('register.store');
        Route::post('forgot-password', 'forgot')->name('password.email');
        Route::post('reset-password', 'reset')->name('password.update');
    });
});
Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
