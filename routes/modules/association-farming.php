<?php

use App\Http\Controllers\Association\FarmReviewController;
use App\Http\Controllers\Association\RecordController;
use Illuminate\Support\Facades\Route;

Route::get('farms', [FarmReviewController::class, 'index'])->name('farms.index');
Route::post('farms/{farm}/review', [FarmReviewController::class, 'review'])->name('farms.review');
Route::get('records', [RecordController::class, 'index'])->name('records.index');
