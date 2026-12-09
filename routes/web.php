<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AffectationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::resource('equipements', EquipmentController::class)->parameters(['equipements' => 'equipment'])
        ->middlewareFor('destroy', 'can:delete-records');
    Route::resource('affectations', AffectationController::class)->except('show')
        ->middlewareFor('destroy', 'can:delete-records');
    Route::resource('maintenances', MaintenanceController::class)->except('show')
        ->middlewareFor('destroy', 'can:delete-records');
    Route::get('/rapports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/rapports/{report}/csv', [ReportController::class, 'exportCsv'])->name('reports.csv');
    Route::get('/rapports/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('can:manage-referentials')->group(function (): void {
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('services', ServiceController::class)->except('show');
    });

    Route::middleware('can:manage-users')->group(function (): void {
        Route::resource('utilisateurs', UserController::class)->except('show')->parameters(['utilisateurs' => 'user']);
        Route::get('/historique', ActivityLogController::class)->name('logs.index');
        Route::delete('/historique/{log}', [ActivityLogController::class, 'destroy'])->name('logs.destroy');
    });
});
