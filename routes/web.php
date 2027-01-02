<?php

use App\Http\Controllers\Shared\LanguageController;
use App\Http\Controllers\Shared\NotificationController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::post('language', LanguageController::class)->name('language');
Route::middleware(['auth', 'auth.session', 'account.ready'])->group(function () {
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{id}', [NotificationController::class, 'read'])->name('notifications.read');
});
