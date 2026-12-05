<?php

use App\Modules\AuthRbac\Http\Controllers\AuditLogController;
use App\Modules\AuthRbac\Http\Controllers\AuthController;
use App\Modules\AuthRbac\Http\Controllers\DashboardController;
use App\Modules\AuthRbac\Http\Controllers\RoleManagementController;
use App\Modules\AuthRbac\Http\Controllers\SettingsController;
use App\Modules\AuthRbac\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'guest'])->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware(['web', 'auth'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::patch('/preferences/theme', [AuthController::class, 'updateTheme'])->name('preferences.theme');
});

Route::middleware(['web', 'auth', 'user.type:staff', 'clinic.context'])
    ->prefix('app')
    ->name('app.')
    ->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/ajustes', [SettingsController::class, 'index'])->name('settings.index');
        Route::put('/ajustes/preferencias', [SettingsController::class, 'updatePreferences'])->name('settings.preferences');
        Route::put('/ajustes/clinica', [SettingsController::class, 'updateClinic'])
            ->middleware('permission:core.clinic.manage')
            ->name('settings.clinic');

        Route::middleware('permission:core.users.manage')->group(function (): void {
            Route::get('/usuarios', [UserManagementController::class, 'index'])->name('users.index');
            Route::post('/usuarios', [UserManagementController::class, 'store'])->name('users.store');
            Route::put('/usuarios/{user}', [UserManagementController::class, 'update'])->name('users.update');
        });

        Route::middleware('permission:core.roles.manage')->group(function (): void {
            Route::get('/roles', [RoleManagementController::class, 'index'])->name('roles.index');
            Route::put('/roles/{role}/permisos', [RoleManagementController::class, 'update'])->name('roles.update');
        });

        Route::middleware('permission:core.audit.view')->group(function (): void {
            Route::get('/auditoria', [AuditLogController::class, 'index'])->name('audit.index');
            Route::get('/auditoria/exportar', [AuditLogController::class, 'export'])->name('audit.export');
            Route::get('/auditoria/depurar/vista-previa', [AuditLogController::class, 'prunePreview'])->name('audit.prune.preview');
            Route::post('/auditoria/depurar', [AuditLogController::class, 'prune'])->name('audit.prune');
        });
    });
