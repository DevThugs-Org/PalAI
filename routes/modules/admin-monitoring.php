<?php

use App\Http\Controllers\Admin\MonitoringController;
use Illuminate\Support\Facades\Route;

Route::get('monitoring', [MonitoringController::class, 'index'])->name('monitoring.index');
