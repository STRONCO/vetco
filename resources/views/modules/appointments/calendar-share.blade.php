@extends('layouts.guest')

@section('title', 'Recordatorio de Cita')

@section('content')
    <div class="vetco-card p-6 sm:p-8 space-y-5">
        <div class="flex items-center gap-3">
            <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl shrink-0" style="background-color: var(--brand-primary-strong);">
                <svg viewBox="0 0 40 40" class="h-6 w-6" fill="none" aria-hidden="true">
                    <path d="M17 7h6v10h10v6H23v10h-6V23H7v-6h10V7z" fill="#FFFFFF"/>
                </svg>
            </span>
            <div>
                <p class="text-xs uppercase font-semibold tracking-wider" style="color: var(--brand-primary);">{{ $appointment->clinic_name }}</p>
                <h1 class="text-lg font-extrabold">Recordatorio de Cita</h1>
            </div>
        </div>

        <dl class="rounded-xl p-4 border space-y-2.5 text-sm" style="background-color: var(--surface-subtle); border-color: var(--border-subtle);">
            <div class="flex justify-between gap-3">
                <dt style="color: var(--text-muted);">Paciente</dt>
                <dd class="font-semibold text-right">{{ $appointment->patient_name }} ({{ $appointment->patient_species }})</dd>
            </div>
            <div class="flex justify-between gap-3">
                <dt style="color: var(--text-muted);">Fecha y Hora</dt>
                <dd class="font-semibold text-right tabular-nums">{{ $start->format('d/m/Y · H:i') }} — {{ $end->format('H:i') }}</dd>
            </div>
            @if($appointment->vet_name)
                <div class="flex justify-between gap-3">
                    <dt style="color: var(--text-muted);">Veterinario</dt>
                    <dd class="font-semibold text-right">{{ $appointment->vet_name }}</dd>
                </div>
            @endif
            <div class="flex justify-between gap-3">
                <dt style="color: var(--text-muted);">Motivo</dt>
                <dd class="text-right">{{ $appointment->reason }}</dd>
            </div>
            @if($appointment->branch_address)
                <div class="flex justify-between gap-3">
                    <dt style="color: var(--text-muted);">Ubicación</dt>
                    <dd class="text-right">{{ $appointment->branch_address }}</dd>
                </div>
            @endif
        </dl>

        <div class="space-y-2.5">
            <a href="{{ $googleCalendarUrl }}" target="_blank" rel="noopener noreferrer" class="vetco-btn vetco-btn-primary w-full">
                Agregar a mi Google Calendar
            </a>
            @if($appointment->branch_maps_url)
                <a href="{{ $appointment->branch_maps_url }}" target="_blank" rel="noopener noreferrer" class="vetco-btn vetco-btn-outline w-full">
                    Ver ubicación en Google Maps
                </a>
            @endif
        </div>
    </div>
@endsection
