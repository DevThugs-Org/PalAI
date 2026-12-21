<?php

use App\Http\Controllers\Farmer\ActivityController;
use App\Http\Controllers\Farmer\ExpenseController;
use App\Http\Controllers\Farmer\FarmController;
use App\Http\Controllers\Farmer\HarvestController;
use Illuminate\Support\Facades\Route;

Route::get('farms', [FarmController::class, 'index'])->name('farms.index');
Route::post('farms', [FarmController::class, 'store'])->name('farms.store');
Route::put('farms/{farm}', [FarmController::class, 'update'])->name('farms.update');
Route::post('farms/{farm}/submit', [FarmController::class, 'submit'])->name('farms.submit');
Route::post('farms/{farm}/plots', [FarmController::class, 'plot'])->name('plots.store');
Route::post('plots/{plot}/seasons', [FarmController::class, 'season'])->name('seasons.store');
Route::patch('seasons/{season}', [FarmController::class, 'transition'])->name('seasons.transition');
Route::get('activities/import', [ActivityController::class, 'journal'])->name('activities.import');
Route::post('activities/import', [ActivityController::class, 'import'])->name('activities.import.store');
foreach (['activities' => ActivityController::class, 'expenses' => ExpenseController::class, 'harvests' => HarvestController::class] as $path => $controller) {
    Route::get($path, [$controller, 'index'])->name($path.'.index');
    Route::post("seasons/{season}/$path", [$controller, 'store'])->name($path.'.store');
}
