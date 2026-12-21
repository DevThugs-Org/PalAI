<?php

use App\Http\Controllers\Farmer\AssistanceController;
use App\Http\Controllers\Farmer\InfoMaterialController;
use Illuminate\Support\Facades\Route;

Route::get('materials', [InfoMaterialController::class, 'index'])->name('materials.index');
Route::get('materials/{material}/download', [InfoMaterialController::class, 'download'])->name('materials.download');
Route::get('assistance', [AssistanceController::class, 'index'])->name('assistance.index');
Route::post('assistance/programs/{program}', [AssistanceController::class, 'apply'])->name('applications.store');
Route::post('assistance/applications/{application}', [AssistanceController::class, 'edit'])->name('applications.update');
Route::post('assistance/applications/{application}/{action}', [AssistanceController::class, 'transition'])->name('applications.transition');
Route::post('assistance/losses/{report?}', [AssistanceController::class, 'saveLoss'])->middleware('throttle:15,1')->name('losses.save');
Route::post('assistance/losses/{report}/submit', [AssistanceController::class, 'submitLoss'])->name('losses.submit');
Route::get('assistance/losses/{report}/evidence', [AssistanceController::class, 'evidence'])->name('losses.evidence');
