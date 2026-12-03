<?php

namespace App\Modules\Patients\Actions;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Modules\Patients\Models\Patient;
use App\Modules\Patients\Models\PatientPreventiveLog;
use Illuminate\Support\Facades\DB;

class SavePatientAction
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly AuditLogger $auditLogger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?Patient $patient = null): Patient
    {
        $clinicId = (int) $this->context->clinicId();
        $isNew = $patient === null;

        return DB::transaction(function () use ($data, $patient, $clinicId, $isNew): Patient {
            $previousWeight = $patient?->current_weight_kg;
            $newWeight = isset($data['current_weight_kg']) && $data['current_weight_kg'] !== ''
                ? (float) $data['current_weight_kg']
                : null;

            $payload = [
                'clinic_id' => $clinicId,
                'owner_id' => (int) $data['owner_id'],
                'name' => trim((string) $data['name']),
                'species' => trim((string) $data['species']),
                'breed' => $data['breed'] ?? null,
                'sex' => (string) $data['sex'],
                'birth_date' => ($data['birth_date'] ?? null) ?: null,
                'color' => $data['color'] ?? null,
                'current_weight_kg' => $newWeight,
                'microchip_number' => $data['microchip_number'] ?? null,
                'reproductive_status' => (string) ($data['reproductive_status'] ?? 'Sin especificar'),
                'allergies' => $data['allergies'] ?? null,
                'chronic_conditions' => $data['chronic_conditions'] ?? null,
            ];

            if ($isNew) {
                $patient = Patient::query()->create($payload);
                $this->auditLogger->log('patient.created', $patient, newValues: ['name' => $patient->name, 'species' => $patient->species]);
            } else {
                $patient->update($payload);
                $this->auditLogger->log('patient.updated', $patient, newValues: ['name' => $patient->name, 'current_weight_kg' => $newWeight]);
            }

            if ($newWeight !== null && ($isNew || (float) $previousWeight !== $newWeight)) {
                PatientPreventiveLog::query()->create([
                    'clinic_id' => $clinicId,
                    'patient_id' => $patient->id,
                    'log_type' => 'weight',
                    'applied_at' => today(),
                    'weight_kg' => $newWeight,
                    'notes' => $isNew ? 'Peso inicial registrado' : 'Actualización de peso en expediente',
                    'is_shared_with_owner' => true,
                ]);
            }

            return $patient;
        });
    }
}
