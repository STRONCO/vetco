<?php

namespace App\Modules\Appointments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Appointments\Services\GoogleCalendarLinkService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CalendarShareController extends Controller
{
    public function show(string $token, GoogleCalendarLinkService $calendarService): View
    {
        $appointment = DB::table('appointments')
            ->join('clinics', 'clinics.id', '=', 'appointments.clinic_id')
            ->join('branches', 'branches.id', '=', 'appointments.branch_id')
            ->join('patients', 'patients.id', '=', 'appointments.patient_id')
            ->join('owners', 'owners.id', '=', 'appointments.owner_id')
            ->leftJoin('users as vets', 'vets.id', '=', 'appointments.veterinarian_id')
            ->where('appointments.calendar_share_token', $token)
            ->whereNull('appointments.deleted_at')
            ->select([
                'appointments.scheduled_start',
                'appointments.scheduled_end',
                'appointments.reason',
                'appointments.status',
                'patients.name as patient_name',
                'patients.species as patient_species',
                'owners.full_name as owner_name',
                'vets.name as vet_name',
                'clinics.name as clinic_name',
                'clinics.phone as clinic_phone',
                'clinics.timezone as clinic_timezone',
                'branches.name as branch_name',
                'branches.address as branch_address',
                'branches.google_maps_url as branch_maps_url',
            ])
            ->first();

        abort_if($appointment === null, 404);

        $timezone = $appointment->clinic_timezone ?: config('vetco.default_timezone');
        $start = Carbon::parse($appointment->scheduled_start, $timezone);
        $end = Carbon::parse($appointment->scheduled_end, $timezone);

        $googleCalendarUrl = $calendarService->buildEventUrl(
            title: "Cita Veterinaria: {$appointment->patient_name} — {$appointment->clinic_name}",
            start: $start,
            end: $end,
            details: implode("\n", array_filter([
                "Paciente: {$appointment->patient_name} ({$appointment->patient_species})",
                "Propietario: {$appointment->owner_name}",
                $appointment->vet_name ? "Médico Veterinario: {$appointment->vet_name}" : null,
                "Motivo: {$appointment->reason}",
                "Clínica: {$appointment->clinic_name} — {$appointment->branch_name}",
                $appointment->clinic_phone ? "Teléfono: {$appointment->clinic_phone}" : null,
            ])),
            location: (string) ($appointment->branch_address ?: $appointment->clinic_name),
            timezone: $timezone
        );

        return view('modules.appointments.calendar-share', compact('appointment', 'start', 'end', 'googleCalendarUrl'));
    }
}
