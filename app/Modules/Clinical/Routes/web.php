<?php

use App\Modules\Clinical\Http\Controllers\AttachmentDownloadController;
use App\Modules\Clinical\Http\Controllers\ClinicalRecordController;
use Illuminate\Support\Facades\Route;

// Descarga/vista previa privada protegida por MediaAttachmentPolicy (sirve a Staff y a Propietarios autorizados)
Route::middleware(['web', 'auth', 'clinic.context'])->group(function (): void {
    Route::get('/archivos/{uuid}', AttachmentDownloadController::class)
        ->whereUuid('uuid')
        ->name('attachments.show');
});

Route::middleware(['web', 'auth', 'user.type:staff', 'clinic.context'])
    ->prefix('app/historias')
    ->name('app.clinical.')
    ->group(function (): void {
        Route::get('/', [ClinicalRecordController::class, 'index'])->name('index');
        Route::get('/nueva', [ClinicalRecordController::class, 'create'])->name('create');
        Route::post('/', [ClinicalRecordController::class, 'store'])->name('store');
        Route::get('/{record}', [ClinicalRecordController::class, 'show'])->name('show');
        Route::get('/{record}/editar', [ClinicalRecordController::class, 'edit'])->name('edit');
        Route::put('/{record}', [ClinicalRecordController::class, 'update'])->name('update');
        Route::get('/{record}/imprimir', [ClinicalRecordController::class, 'print'])->name('print');
        Route::post('/{record}/notas', [ClinicalRecordController::class, 'storeNote'])->name('notes.store');
        Route::patch('/{record}/compartir', [ClinicalRecordController::class, 'toggleShare'])->name('share');
        Route::post('/{record}/archivos', [ClinicalRecordController::class, 'uploadAttachment'])->name('attachments.store');
        Route::put('/{record}/archivos/{attachment}', [ClinicalRecordController::class, 'updateAttachment'])->name('attachments.update');
        Route::patch('/{record}/archivos/{attachment}/compartir', [ClinicalRecordController::class, 'toggleAttachmentShare'])->name('attachments.share');
        Route::delete('/{record}/archivos/{attachment}', [ClinicalRecordController::class, 'destroyAttachment'])->name('attachments.destroy');
    });
