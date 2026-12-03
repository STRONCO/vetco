<?php

use App\Modules\Hospitalization\Http\Controllers\HospitalizationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'user.type:staff', 'clinic.context'])
    ->prefix('app/hospitalizacion')
    ->name('app.hospitalization.')
    ->group(function (): void {
        Route::get('/', [HospitalizationController::class, 'index'])->name('index');
        Route::post('/', [HospitalizationController::class, 'store'])->name('store');

        // Gestión del mapa de jaulas y camas
        Route::post('/jaulas', [HospitalizationController::class, 'storeKennel'])->name('kennels.store');
        Route::patch('/jaulas/reordenar', [HospitalizationController::class, 'reorderKennels'])->name('kennels.reorder');
        Route::put('/jaulas/{kennel}', [HospitalizationController::class, 'updateKennel'])->name('kennels.update');
        Route::patch('/jaulas/{kennel}/estado', [HospitalizationController::class, 'updateKennelStatus'])->name('kennels.status');
        Route::delete('/jaulas/{kennel}', [HospitalizationController::class, 'destroyKennel'])->name('kennels.destroy');

        // Expediente y operaciones de hospitalización
        Route::get('/{hospitalization}', [HospitalizationController::class, 'show'])->name('show');
        Route::patch('/{hospitalization}/jaula', [HospitalizationController::class, 'assignKennel'])->name('kennel.assign');
        Route::post('/{hospitalization}/evolucion', [HospitalizationController::class, 'storeFlowsheet'])->name('flowsheet.store');
        Route::post('/{hospitalization}/medicacion', [HospitalizationController::class, 'storeMedication'])->name('meds.store');
        Route::post('/{hospitalization}/medicacion/{medication}/aplicar', [HospitalizationController::class, 'administerMedication'])->name('meds.administer');
        Route::post('/{hospitalization}/egreso', [HospitalizationController::class, 'discharge'])->name('discharge');
    });
