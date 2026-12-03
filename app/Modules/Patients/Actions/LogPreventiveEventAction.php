<?php

namespace App\Modules\Patients\Actions;

use App\Core\Services\AuditLogger;
use App\Modules\Patients\Models\Patient;
use App\Modules\Patients\Models\PatientPreventiveLog;
use Illuminate\Support\Facades\DB;

class LogPreventiveEventAction
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Patient $patient, array $data): PatientPreventiveLog
    {
        return DB::transaction(function () use ($patient, $data): PatientPreventiveLog {
            $log = PatientPreventiveLog::query()->create([
                'clinic_id' => $patient->clinic_id,
                'patient_id' => $patient->id,
                'log_type' => (string) $data['log_type'],
                'applied_at' => $data['applied_at'],
                'next_due_at' => ($data['next_due_at'] ?? null) ?: null,
                'product_name' => $data['product_name'] ?? null,
                'brand' => $data['brand'] ?? null,
                'batch_number' => $data['batch_number'] ?? null,
                'weight_kg' => isset($data['weight_kg']) && $data['weight_kg'] !== '' ? (float) $data['weight_kg'] : null,
                'notes' => $data['notes'] ?? null,
                'is_shared_with_owner' => (bool) ($data['is_shared_with_owner'] ?? true),
            ]);

            if ($log->log_type === 'weight' && $log->weight_kg !== null) {
                $patient->update(['current_weight_kg' => $log->weight_kg]);
            }

            $this->auditLogger->log('patient.preventive_logged', $log, newValues: [
                'patient_id' => $patient->id,
                'log_type' => $log->log_type,
                'product_name' => $log->product_name,
            ]);

            return $log;
        });
    }
}
