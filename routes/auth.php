<?php

use App\Http\Controllers\Shared\AuthController;
use App\Http\Controllers\Shared\VerificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::view('login', 'auth.login')->name('login');
    Route::view('register', 'auth.register')->name('register');
    Route::view('forgot-password', 'auth.forgot')->name('password.request');
    Route::get('reset-password/{token}', fn (string $token) => view('auth.reset', compact('token')))->name('password.reset');

    Route::post('login', 'login')->middleware('throttle:login.store')->name('login.store');
    Route::post('register', 'register')->middleware('throttle:register.store')->name('register.store');
    Route::post('forgot-password', 'forgot')->middleware('throttle:password.email')->name('password.email');
    Route::post('reset-password', 'reset')->middleware('throttle:password.update')->name('password.update');
});
Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::controller(VerificationController::class)->group(function () {
    Route::get('email/verify/{id}/{hash}', 'verify')->middleware('throttle:10,1,verify-link')->name('verification.verify');
    Route::middleware(['auth', 'auth.session'])->group(function () {
        Route::get('email/verify', 'notice')->name('verification.notice');
        Route::post('email/verification-notification', 'send')->middleware('throttle:verify-send')->name('verification.send');
        Route::get('account/access', 'access')->name('account.access');
    });
});
