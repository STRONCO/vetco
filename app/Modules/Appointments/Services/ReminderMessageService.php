<?php

namespace App\Modules\Appointments\Services;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\AuthRbac\Models\Clinic;
use App\Modules\AuthRbac\Models\ClinicSetting;

class ReminderMessageService
{
    public function __construct(private readonly GoogleCalendarLinkService $calendarService) {}

    public function renderMessage(Appointment $appointment, Clinic $clinic): string
    {
        $appointment->loadMissing(['owner', 'patient', 'veterinarian', 'branch']);

        $template = ClinicSetting::query()
            ->withoutClinicScope()
            ->where('clinic_id', $clinic->id)
            ->where('setting_key', 'whatsapp_reminder_template')
            ->value('setting_value') ?: (string) config('vetco.default_whatsapp_template');

        $replacements = [
            '{propietario}' => $appointment->owner?->full_name ?? 'Propietario',
            '{paciente}' => $appointment->patient?->name ?? 'tu mascota',
            '{fecha}' => $appointment->scheduled_start?->format('d/m/Y') ?? '',
            '{hora}' => $appointment->scheduled_start?->format('H:i') ?? '',
            '{motivo}' => $appointment->reason,
            '{medico}' => $appointment->veterinarian?->name ?? 'equipo médico',
            '{clinica}' => $clinic->name,
            '{telefonoClinica}' => $clinic->phone ?? '',
            '{calendarLink}' => $appointment->calendarShareUrl(),
        ];

        return strtr($template, $replacements);
    }

    public function buildWhatsAppUrl(Appointment $appointment, Clinic $clinic, ?string $customMessage = null): string
    {
        $appointment->loadMissing('owner');
        $digits = preg_replace('/\D+/', '', (string) ($appointment->owner?->phone ?? '')) ?: '';
        $countryCode = preg_replace('/\D+/', '', (string) ($clinic->country_code ?: '52')) ?: '52';

        if (strlen($digits) === 10) {
            $digits = $countryCode.$digits;
        }

        $message = $customMessage ?: $this->renderMessage($appointment, $clinic);

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }

    public function buildMailtoUrl(Appointment $appointment, Clinic $clinic, ?string $customMessage = null): ?string
    {
        $appointment->loadMissing(['owner', 'patient']);
        $email = trim((string) ($appointment->owner?->email ?? ''));
        if ($email === '') {
            return null;
        }

        $subject = "Recordatorio de cita: {$appointment->patient?->name} — {$clinic->name}";
        $body = $customMessage ?: $this->renderMessage($appointment, $clinic);

        return 'mailto:'.rawurlencode($email).'?subject='.rawurlencode($subject).'&body='.rawurlencode($body);
    }

    public function buildDirectGoogleCalendarUrl(Appointment $appointment, Clinic $clinic): string
    {
        $appointment->loadMissing(['owner', 'patient', 'veterinarian', 'branch']);

        $timezone = $clinic->timezone ?: (string) config('vetco.default_timezone');
        $location = (string) ($appointment->branch?->address ?: $clinic->address ?: $clinic->name);

        return $this->calendarService->buildEventUrl(
            title: "Cita Veterinaria: {$appointment->patient?->name} — {$clinic->name}",
            start: $appointment->scheduled_start->copy()->timezone($timezone),
            end: $appointment->scheduled_end->copy()->timezone($timezone),
            details: implode("\n", array_filter([
                "Paciente: {$appointment->patient?->name}",
                "Propietario: {$appointment->owner?->full_name}",
                $appointment->veterinarian ? "Veterinario: {$appointment->veterinarian->name}" : null,
                "Motivo: {$appointment->reason}",
                "Teléfono clínica: {$clinic->phone}",
            ])),
            location: $location,
            timezone: $timezone
        );
    }
}
