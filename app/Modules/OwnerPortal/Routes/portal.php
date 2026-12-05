<?php

use App\Modules\AuthRbac\Http\Controllers\AuthController;
use App\Modules\OwnerPortal\Http\Controllers\PortalDashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web'])->prefix('portal')->name('portal.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AuthController::class, 'showPortalLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'portalLogin'])->name('login.attempt');
    });

    Route::middleware(['auth', 'user.type:owner', 'clinic.context', 'permission:portal.access'])->group(function (): void {
        Route::get('/', PortalDashboardController::class)->name('dashboard');
        Route::patch('/mascotas/{patient}/visual', [PortalDashboardController::class, 'updatePetVisualMode'])->name('patients.visual-mode');
    });
});
