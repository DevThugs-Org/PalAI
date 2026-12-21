<?php

use App\Http\Controllers\Admin\ApplicationReviewController;
use App\Http\Controllers\Admin\AssistanceProgramController;
use App\Http\Controllers\Admin\IncomeLossReviewController;
use App\Http\Controllers\Admin\InfoMaterialController;
use App\Http\Controllers\Farmer\AssistanceController;
use Illuminate\Support\Facades\Route;

Route::get('materials', [InfoMaterialController::class, 'index'])->name('materials.index');
Route::post('materials/{material?}', [InfoMaterialController::class, 'save'])->middleware('throttle:15,1')->name('materials.save');
Route::post('materials/{material}/{status}', [InfoMaterialController::class, 'transition'])->name('materials.transition');
Route::get('assistance', [AssistanceProgramController::class, 'index'])->name('assistance.index');
Route::post('assistance/{program?}', [AssistanceProgramController::class, 'save'])->name('assistance.save');
Route::get('income-loss/{report}/evidence', [AssistanceController::class, 'evidence'])->name('income-loss.evidence');
Route::get('applications', [ApplicationReviewController::class, 'index'])->name('applications.index');
Route::post('applications/{item}/start', [ApplicationReviewController::class, 'start'])->name('applications.start');
Route::post('applications/{item}/decide', [ApplicationReviewController::class, 'decide'])->name('applications.decide');
Route::get('income-loss', [IncomeLossReviewController::class, 'index'])->name('income-loss.index');
Route::post('income-loss/{item}/start', [IncomeLossReviewController::class, 'start'])->name('income-loss.start');
Route::post('income-loss/{item}/decide', [IncomeLossReviewController::class, 'decide'])->name('income-loss.decide');
