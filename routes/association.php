<?php

use App\Http\Controllers\Association\AnnouncementController;
use App\Http\Controllers\Association\AssistanceController;
use App\Http\Controllers\Association\DashboardController;
use App\Http\Controllers\Association\MemberController;
use App\Http\Controllers\Association\ReportController;
use App\Http\Controllers\Association\SubscriptionController;
use Illuminate\Support\Facades\Route;

foreach (glob(__DIR__.'/modules/association-*.php') as $module) {
    require $module;
}
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('reports/summary-export', [ReportController::class, 'summaryExport'])->middleware('throttle:5,1')->name('reports.summary-export');
Route::get('reports/export', [ReportController::class, 'export'])->middleware('throttle:5,1')->name('reports.export');
Route::get('members', [MemberController::class, 'index'])->name('members.index');
Route::get('members/{member}', [MemberController::class, 'show'])->name('members.show');
Route::post('members/{member}', [MemberController::class, 'update'])->name('members.update');
Route::get('subscription', [SubscriptionController::class, 'index'])->name('subscription.index');
Route::post('subscription', [SubscriptionController::class, 'store'])->name('subscription.store');
Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
Route::post('announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
Route::redirect('dashboard', '/association');

Route::get('assistance', [AssistanceController::class, 'index'])->name('assistance.index');
