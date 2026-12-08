<?php

namespace App\Modules\Appointments\Actions;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Core\Support\AuditDiff;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Services\OverlapDetectorService;
use App\Modules\Patients\Models\Patient;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveAppointmentAction
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly OverlapDetectorService $overlapDetector,
        private readonly AuditLogger $auditLogger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?Appointment $appointment = null): Appointment
    {
        $clinicId = (int) $this->context->clinicId();
        $branchId = (int) $this->context->branchId();
        $isNew = $appointment === null;

        $patient = Patient::query()->findOrFail((int) $data['patient_id']);
        $start = Carbon::parse("{$data['scheduled_date']} {$data['scheduled_time']}");
        $duration = (int) $data['duration_min'];
        $end = $start->copy()->addMinutes($duration);
        $vetId = ! empty($data['veterinarian_id']) ? (int) $data['veterinarian_id'] : null;

        if (empty($data['allow_overlap']) && in_array($data['status'], ['programada', 'confirmada', 'en_consulta'], true)) {
            $overlaps = $this->overlapDetector->findOverlaps($clinicId, $vetId, $start, $end, $appointment?->id);
            if ($overlaps->isNotEmpty()) {
                $first = $overlaps->first();
                throw ValidationException::withMessages([
                    'scheduled_time' => sprintf(
                        'Empalme de horario detectado con %s (%s–%s). Marca "Permitir empalme" si deseas agendar de todas formas.',
                        $first->patient?->name ?? 'otra cita',
                        $first->scheduled_start->format('H:i'),
                        $first->scheduled_end->format('H:i')
                    ),
                ]);
            }
        }

        return DB::transaction(function () use ($data, $appointment, $clinicId, $branchId, $patient, $start, $end, $duration, $vetId, $isNew): Appointment {
            $payload = [
                'clinic_id' => $clinicId,
                'branch_id' => $branchId,
                'owner_id' => $patient->owner_id,
                'patient_id' => $patient->id,
                'veterinarian_id' => $vetId,
                'appointment_type_id' => (int) $data['appointment_type_id'],
                'scheduled_start' => $start,
                'scheduled_end' => $end,
                'duration_min' => $duration,
                'priority' => (string) $data['priority'],
                'status' => (string) $data['status'],
                'reason' => trim((string) $data['reason']),
                'internal_notes' => $data['internal_notes'] ?? null,
                'is_shared_with_owner' => (bool) ($data['is_shared_with_owner'] ?? true),
            ];

            if ($isNew) {
                $appointment = Appointment::query()->create($payload);
                $this->auditLogger->log('appointment.created', $appointment, newValues: array_filter([
                    'patient_id' => $patient->id,
                    'scheduled_start' => $start->format('Y-m-d H:i'),
                    'duration_min' => $duration,
                    'priority' => $appointment->priority,
                    'status' => $appointment->status,
                    'reason' => $appointment->reason,
                ], static fn ($v): bool => $v !== null && $v !== ''));
            } else {
                $trackedKeys = [
                    'patient_id', 'veterinarian_id', 'appointment_type_id',
                    'scheduled_start', 'duration_min', 'priority', 'status',
                    'reason', 'internal_notes', 'is_shared_with_owner',
                ];
                $before = AuditDiff::snapshot($appointment, $trackedKeys);
                $appointment->update($payload);
                $appointment->refresh();
                $after = AuditDiff::snapshot($appointment, $trackedKeys);
                [$oldDiff, $newDiff] = AuditDiff::between($before, $after, $trackedKeys);

                if ($oldDiff !== [] || $newDiff !== []) {
                    $this->auditLogger->log('appointment.updated', $appointment, oldValues: $oldDiff, newValues: $newDiff);
                }
            }

            return $appointment;
        });
    }
}
