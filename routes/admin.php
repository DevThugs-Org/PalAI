<?php

use App\Http\Controllers\Admin\AssociationController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FarmerController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Association\MemberController;
use Illuminate\Support\Facades\Route;

foreach (glob(__DIR__.'/modules/admin-*.php') as $module) {
    require $module;
}
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('reports/export', [ReportController::class, 'export'])->middleware('throttle:5,1,admin-export')->name('reports.export');
Route::get('associations', [AssociationController::class, 'index'])->name('associations.index');
Route::post('associations', [AssociationController::class, 'store'])->name('associations.store');
Route::post('associations/{association}/officer', [AssociationController::class, 'officer'])->name('associations.officer');
Route::post('associations/payments/{subscription}/confirm', [AssociationController::class, 'confirm'])->name('associations.confirm');
Route::post('associations/payments/{subscription}/cancel', [AssociationController::class, 'cancel'])->name('associations.cancel');
Route::get('farmers', [FarmerController::class, 'index'])->name('farmers.index');
Route::post('farmers/{farmer}', [FarmerController::class, 'update'])->name('farmers.update');
Route::post('members/{member}', [MemberController::class, 'update'])->name('members.update');
Route::get('audit', [AuditLogController::class, 'index'])->name('audit.index');
Route::redirect('dashboard', '/admin');
Route::get('subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions.index');
Route::get('farmers/{farmer}', [FarmerController::class, 'show'])->whereNumber('farmer')->name('farmers.show');
Route::get('associations/create', [AssociationController::class, 'create'])->name('associations.create');
Route::get('associations/{association}', [AssociationController::class, 'show'])->whereNumber('association')->name('associations.show');
Route::get('associations/{association}/edit', [AssociationController::class, 'edit'])->whereNumber('association')->name('associations.edit');
Route::put('associations/{association}', [AssociationController::class, 'update'])->whereNumber('association')->name('associations.update');
