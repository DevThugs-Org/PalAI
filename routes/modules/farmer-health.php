<?php

use App\Http\Controllers\Farmer\DiseaseAssessmentController;
use App\Http\Controllers\Farmer\ForecastController;
use App\Http\Controllers\Farmer\WeatherController;
use Illuminate\Support\Facades\Route;

Route::get('forecasts', ForecastController::class)->name('forecasts.index');
Route::get('weather', WeatherController::class)->name('weather.index');
Route::controller(DiseaseAssessmentController::class)->prefix('disease')->name('disease.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
    Route::get('{assessment}', 'show')->name('show');
    Route::get('{assessment}/photo', 'photo')->name('photo');
    Route::post('{assessment}/retry', 'retry')->middleware('throttle:5,1')->name('retry');
});
