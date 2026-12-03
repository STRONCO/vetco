<?php

use App\Modules\Billing\Http\Controllers\CashRegisterController;
use App\Modules\Billing\Http\Controllers\InvoiceController;
use App\Modules\Billing\Http\Controllers\PosController;
use Illuminate\Support\Facades\Route;

// Vista imprimible compartible también para Propietarios autorizados vía InvoicePolicy
Route::middleware(['web', 'auth', 'clinic.context'])->group(function (): void {
    Route::get('/comprobantes/{invoice}/imprimir', [InvoiceController::class, 'print'])
        ->name('billing.invoices.print');
});

Route::middleware(['web', 'auth', 'user.type:staff', 'clinic.context'])
    ->prefix('app')
    ->name('app.billing.')
    ->group(function (): void {
        Route::get('/caja', [CashRegisterController::class, 'index'])->name('cash.index');
        Route::get('/caja/historial', [CashRegisterController::class, 'history'])->name('cash.history');
        Route::get('/caja/exportar', [CashRegisterController::class, 'export'])->name('cash.export');
        Route::post('/caja/abrir', [CashRegisterController::class, 'open'])->name('cash.open');
        Route::get('/caja/{session}', [CashRegisterController::class, 'show'])->name('cash.show');
        Route::get('/caja/{session}/imprimir', [CashRegisterController::class, 'print'])->name('cash.print');
        Route::get('/caja/{session}/exportar', [CashRegisterController::class, 'exportSession'])->name('cash.export-session');
        Route::post('/caja/{session}/movimiento', [CashRegisterController::class, 'storeMovement'])->name('cash.movement');
        Route::post('/caja/{session}/cerrar', [CashRegisterController::class, 'close'])->name('cash.close');

        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::get('/pos/productos', [PosController::class, 'searchProducts'])->name('pos.products');
        Route::get('/pos/propietarios', [PosController::class, 'searchOwners'])->name('pos.owners');
        Route::post('/pos/propietarios', [PosController::class, 'quickStoreOwner'])->name('pos.owners.store');
        Route::get('/pos/propietarios/{owner}/pacientes', [PosController::class, 'ownerPatients'])->name('pos.owner_patients');
        Route::post('/pos/cobrar', [PosController::class, 'checkout'])->name('pos.checkout');

        Route::get('/facturacion', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/facturacion/exportar', [InvoiceController::class, 'export'])->name('invoices.export');
        Route::get('/facturacion/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::post('/facturacion/{invoice}/abonos', [InvoiceController::class, 'storePayment'])->name('invoices.payments.store');
        Route::post('/facturacion/{invoice}/anular', [InvoiceController::class, 'void'])->name('invoices.void');
    });
