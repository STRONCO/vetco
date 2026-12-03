<?php

use App\Modules\Inventory\Http\Controllers\InventoryController;
use App\Modules\Inventory\Http\Controllers\KardexController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'user.type:staff', 'clinic.context'])
    ->prefix('app/inventario')
    ->name('app.inventory.')
    ->group(function (): void {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::post('/productos', [InventoryController::class, 'store'])->name('products.store');
        Route::put('/productos/{product}', [InventoryController::class, 'update'])->name('products.update');
        Route::post('/productos/{product}/ajustar', [InventoryController::class, 'adjustStock'])->name('products.adjust');
        Route::post('/categorias', [InventoryController::class, 'storeCategory'])->name('categories.store');
        Route::post('/proveedores', [InventoryController::class, 'storeSupplier'])->name('suppliers.store');

        Route::get('/kardex', [KardexController::class, 'index'])->name('kardex');
        Route::get('/kardex/exportar', [KardexController::class, 'export'])->name('kardex.export');
        Route::get('/compras', [KardexController::class, 'purchases'])->name('purchases');
        Route::post('/compras', [KardexController::class, 'storePurchase'])->name('purchases.store');
    });
