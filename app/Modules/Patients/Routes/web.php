<?php

use App\Modules\Patients\Http\Controllers\OwnerController;
use App\Modules\Patients\Http\Controllers\PatientController;
use App\Modules\Patients\Http\Controllers\SpeciesVisualController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'clinic.context'])
    ->get('/media/pacientes/{patient}/avatar', [PatientController::class, 'avatar'])
    ->name('media.patients.avatar');

Route::middleware(['web', 'auth', 'user.type:staff', 'clinic.context'])
    ->prefix('app')
    ->name('app.')
    ->group(function (): void {
        Route::get('/propietarios', [OwnerController::class, 'index'])->name('owners.index');
        Route::get('/propietarios/buscar', [OwnerController::class, 'search'])->name('owners.search');
        Route::post('/propietarios', [OwnerController::class, 'store'])->name('owners.store');
        Route::put('/propietarios/{owner}', [OwnerController::class, 'update'])->name('owners.update');
        Route::patch('/propietarios/{owner}/estado', [OwnerController::class, 'toggleStatus'])->name('owners.toggle-status');

        Route::get('/pacientes', [PatientController::class, 'index'])->name('patients.index');
        Route::get('/pacientes/buscar', [PatientController::class, 'search'])->name('patients.search');
        Route::post('/pacientes', [PatientController::class, 'store'])->name('patients.store');
        Route::get('/pacientes/{patient}', [PatientController::class, 'show'])->name('patients.show');
        Route::put('/pacientes/{patient}', [PatientController::class, 'update'])->name('patients.update');
        Route::patch('/pacientes/{patient}/estado', [PatientController::class, 'toggleStatus'])->name('patients.toggle-status');
        Route::patch('/pacientes/{patient}/visual', [PatientController::class, 'updateVisualMode'])->name('patients.visual-mode');
        Route::post('/pacientes/{patient}/preventivo', [PatientController::class, 'storePreventive'])->name('patients.preventive.store');

        Route::get('/ajustes/grabados-especies', [SpeciesVisualController::class, 'index'])->name('settings.species-visuals.index');
        Route::post('/ajustes/grabados-especies', [SpeciesVisualController::class, 'store'])->name('settings.species-visuals.store');
        Route::put('/ajustes/grabados-especies/base/{key}', [SpeciesVisualController::class, 'updateBuiltIn'])->name('settings.species-visuals.builtin.update');
        Route::put('/ajustes/grabados-especies/{visual}', [SpeciesVisualController::class, 'update'])->name('settings.species-visuals.update');
        Route::delete('/ajustes/grabados-especies/{visual}', [SpeciesVisualController::class, 'destroy'])->name('settings.species-visuals.destroy');
    });
