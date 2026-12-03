<?php

use App\Modules\Grooming\Http\Controllers\GroomingController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'user.type:staff', 'clinic.context'])
    ->prefix('app/estetica')
    ->name('app.grooming.')
    ->group(function (): void {
        Route::get('/', [GroomingController::class, 'index'])->name('index');
        Route::post('/ordenes', [GroomingController::class, 'storeOrder'])->name('orders.store');

        Route::get('/servicios', [GroomingController::class, 'services'])->name('services.index');
        Route::post('/servicios', [GroomingController::class, 'storeService'])->name('services.store');
        Route::put('/servicios/{service}', [GroomingController::class, 'updateService'])->name('services.update');

        Route::get('/{order}', [GroomingController::class, 'showOrder'])->name('show');
        Route::put('/{order}', [GroomingController::class, 'updateOrderStatus'])->name('update');
        Route::post('/{order}/fotos', [GroomingController::class, 'uploadPhoto'])->name('photos.store');
    });

