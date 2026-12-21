<?php

use App\Http\Controllers\BriefController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');
Route::post('/brief', BriefController::class)->middleware('throttle:5,1');
