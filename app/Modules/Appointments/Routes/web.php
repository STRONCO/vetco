<?php

use App\Modules\Appointments\Http\Controllers\AppointmentController;
use App\Modules\Appointments\Http\Controllers\CalendarShareController;
use Illuminate\Support\Facades\Route;

// Ruta pública con token seguro para que el propietario agregue su cita a Google Calendar (sin .ics)
Route::middleware('web')->group(function (): void {
    Route::get('/c/{token}', [CalendarShareController::class, 'show'])
        ->where('token', '[A-Za-z0-9_-]{16,64}')
        ->name('appointments.calendar.share');
});

Route::middleware(['web', 'auth', 'user.type:staff', 'clinic.context'])
    ->prefix('app/agenda')
    ->name('app.appointments.')
    ->group(function (): void {
        Route::get('/', [AppointmentController::class, 'index'])->name('index');
        Route::post('/', [AppointmentController::class, 'store'])->name('store');
        Route::put('/{appointment}', [AppointmentController::class, 'update'])->name('update');
        Route::patch('/{appointment}/estado', [AppointmentController::class, 'updateStatus'])->name('status');
        Route::post('/{appointment}/recordatorio', [AppointmentController::class, 'remind'])->name('remind');
        Route::post('/{appointment}/atender', [AppointmentController::class, 'attend'])->name('attend');
        Route::patch('/vista-preferida', [AppointmentController::class, 'pinPreferredView'])->name('pin-view');
    });
