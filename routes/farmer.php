<?php

use App\Http\Controllers\Farmer\DashboardController;
use App\Http\Controllers\Farmer\ProfileController;
use App\Http\Controllers\Farmer\RecordSharingController;
use App\Http\Controllers\Farmer\ReportController;
use Illuminate\Support\Facades\Route;

foreach (glob(__DIR__.'/modules/farmer-*.php') as $module) {
    require $module;
}
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('reports/export', [ReportController::class, 'export'])->middleware('throttle:5,1')->name('reports.export');
Route::get('profile', [ProfileController::class, 'index'])->name('profile.index');
Route::post('profile', [ProfileController::class, 'update'])->name('profile.update');
Route::post('profile/join/{association}', [ProfileController::class, 'join'])->name('profile.join');
Route::post('profile/leave/{member}', [ProfileController::class, 'leave'])->name('profile.leave');
Route::redirect('dashboard', '/farmer');

Route::post('profile/sharing/{member}', [RecordSharingController::class, 'update'])->name('profile.sharing');
