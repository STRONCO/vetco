<?php

namespace App\Modules\Hospitalization\Services;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Core\Support\FolioGenerator;
use App\Modules\Hospitalization\Models\Hospitalization;
use App\Modules\Hospitalization\Models\HospitalizationFlowsheet;
use App\Modules\Hospitalization\Models\HospitalizationMedication;
use App\Modules\Hospitalization\Models\Kennel;
use App\Modules\Patients\Models\Patient;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HospitalizationService
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly FolioGenerator $folioGenerator,
        private readonly AuditLogger $auditLogger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function admit(array $data): Hospitalization
    {
        $clinicId = (int) $this->context->clinicId();
        $branchId = (int) $this->context->branchId();
        $patient = Patient::query()->findOrFail((int) $data['patient_id']);

        return DB::transaction(function () use ($data, $clinicId, $branchId, $patient): Hospitalization {
            $kennelId = ! empty($data['kennel_id']) ? (int) $data['kennel_id'] : null;

            if ($kennelId !== null) {
                $kennel = Kennel::query()->where('branch_id', $branchId)->lockForUpdate()->findOrFail($kennelId);
                if ($kennel->status !== 'available') {
                    throw ValidationException::withMessages(['kennel_id' => "La jaula {$kennel->name} no está disponible actualmente."]);
                }
                $kennel->update(['status' => 'occupied']);
            }

            do {
                $admissionNumber = $this->folioGenerator->next($clinicId, 'hospitalization', 'HOSP', null, 4);
            } while (
                DB::table('hospitalizations')
                    ->where('clinic_id', $clinicId)
                    ->where('admission_number', $admissionNumber)
                    ->exists()
            );

            $hosp = Hospitalization::query()->create([
                'clinic_id' => $clinicId,
                'branch_id' => $branchId,
                'admission_number' => $admissionNumber,
                'owner_id' => $patient->owner_id,
                'patient_id' => $patient->id,
                'kennel_id' => $kennelId,
                'attending_vet_id' => (int) $data['attending_vet_id'],
                'admitted_at' => now(),
                'expected_discharge_at' => ($data['expected_discharge_at'] ?? null) ?: null,
                'triage_level' => (string) $data['triage_level'],
                'status' => 'admitted',
                'admission_reason' => trim((string) $data['admission_reason']),
                'diet_instructions' => ($data['diet_instructions'] ?? null) ?: null,
                'is_shared_with_owner' => (bool) ($data['is_shared_with_owner'] ?? false),
            ]);

            $this->auditLogger->log('hospitalization.admitted', $hosp, newValues: [
                'admission_number' => $hosp->admission_number,
                'patient_id' => $patient->id,
                'kennel_id' => $kennelId,
            ]);

            return $hosp;
        });
    }

    public function assignOrChangeKennel(
        Hospitalization $hosp,
        ?int $newKennelId,
        string $previousKennelStatus = 'cleaning'
    ): Hospitalization {
        if ($hosp->status !== 'admitted') {
            throw ValidationException::withMessages([
                'kennel_id' => 'Solo se puede asignar o cambiar la jaula de un paciente internado.',
            ]);
        }

        $safePreviousStatus = in_array($previousKennelStatus, ['cleaning', 'available', 'maintenance'], true)
            ? $previousKennelStatus
            : 'cleaning';

        return DB::transaction(function () use ($hosp, $newKennelId, $safePreviousStatus): Hospitalization {
            $oldKennelId = $hosp->kennel_id !== null ? (int) $hosp->kennel_id : null;

            if ($oldKennelId === $newKennelId) {
                return $hosp;
            }

            if ($newKennelId !== null) {
                $newKennel = Kennel::query()
                    ->where('branch_id', $hosp->branch_id)
                    ->lockForUpdate()
                    ->findOrFail($newKennelId);

                if ($newKennel->status !== 'available') {
                    throw ValidationException::withMessages([
                        'kennel_id' => "La jaula {$newKennel->name} no está disponible actualmente.",
                    ]);
                }

                $newKennel->update(['status' => 'occupied']);
            }

            if ($oldKennelId !== null) {
                Kennel::query()
                    ->whereKey($oldKennelId)
                    ->lockForUpdate()
                    ->update(['status' => $safePreviousStatus]);
            }

            $hosp->update(['kennel_id' => $newKennelId]);

            $this->auditLogger->log(
                'hospitalization.kennel_changed',
                $hosp,
                oldValues: ['kennel_id' => $oldKennelId],
                newValues: [
                    'kennel_id' => $newKennelId,
                    'previous_kennel_status' => $oldKennelId !== null ? $safePreviousStatus : null,
                ]
            );

            return $hosp->fresh(['kennel']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createKennel(array $data): Kennel
    {
        $branchId = (int) $this->context->branchId();
        $maxOrder = (int) Kennel::query()
            ->where('branch_id', $branchId)
            ->where('ward', $data['ward'])
            ->max('sort_order');

        $kennel = Kennel::query()->create([
            'branch_id' => $branchId,
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'ward' => (string) $data['ward'],
            'size' => (string) $data['size'],
            'daily_rate' => round((float) $data['daily_rate'], 2),
            'status' => 'available',
            'sort_order' => $maxOrder + 1,
        ]);

        $this->auditLogger->log('hospitalization.kennel_created', $kennel, newValues: [
            'code' => $kennel->code,
            'name' => $kennel->name,
            'ward' => $kennel->ward,
            'size' => $kennel->size,
            'daily_rate' => $kennel->daily_rate,
        ]);

        return $kennel;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateKennel(Kennel $kennel, array $data): Kennel
    {
        $branchId = (int) $this->context->branchId();
        abort_unless((int) $kennel->branch_id === $branchId, 404);

        $oldValues = $kennel->only(['code', 'name', 'ward', 'size', 'daily_rate', 'sort_order']);
        $newWard = (string) $data['ward'];
        $sortOrder = (int) $kennel->sort_order;

        if ($newWard !== $kennel->ward) {
            $sortOrder = (int) Kennel::query()
                ->where('branch_id', $branchId)
                ->where('ward', $newWard)
                ->max('sort_order') + 1;
        }

        $kennel->update([
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'ward' => $newWard,
            'size' => (string) $data['size'],
            'daily_rate' => round((float) $data['daily_rate'], 2),
            'sort_order' => $sortOrder,
        ]);

        $this->auditLogger->log(
            'hospitalization.kennel_updated',
            $kennel,
            oldValues: $oldValues,
            newValues: $kennel->only(['code', 'name', 'ward', 'size', 'daily_rate', 'sort_order'])
        );

        return $kennel;
    }

    public function updateKennelStatus(Kennel $kennel, string $status): Kennel
    {
        $branchId = (int) $this->context->branchId();
        abort_unless((int) $kennel->branch_id === $branchId, 404);

        if ($status === 'occupied') {
            throw ValidationException::withMessages([
                'status' => 'Una jaula solo se marca como ocupada al registrar o trasladar un ingreso hospitalario.',
            ]);
        }

        $hasActiveAdmission = $kennel->hospitalizations()->where('status', 'admitted')->exists();
        if ($kennel->status === 'occupied' || $hasActiveAdmission) {
            throw ValidationException::withMessages([
                'status' => "La jaula {$kennel->name} tiene un paciente internado. Cambia de jaula o registra el egreso primero.",
            ]);
        }

        $oldStatus = $kennel->status;
        $kennel->update(['status' => $status]);

        $this->auditLogger->log(
            'hospitalization.kennel_status_updated',
            $kennel,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $status]
        );

        return $kennel;
    }

    public function deleteKennel(Kennel $kennel): void
    {
        $branchId = (int) $this->context->branchId();
        abort_unless((int) $kennel->branch_id === $branchId, 404);

        $hasActiveAdmission = $kennel->hospitalizations()->where('status', 'admitted')->exists();
        if ($kennel->status === 'occupied' || $hasActiveAdmission) {
            throw ValidationException::withMessages([
                'kennel' => "No se puede eliminar la jaula {$kennel->name} porque está ocupada por un paciente internado.",
            ]);
        }

        DB::transaction(function () use ($kennel): void {
            $originalCode = $kennel->code;
            $archivedSuffix = '#D'.$kennel->id;
            $archivedCode = mb_substr($originalCode, 0, max(1, 30 - strlen($archivedSuffix))).$archivedSuffix;

            $kennel->update(['code' => $archivedCode]);
            $kennel->delete();

            $this->auditLogger->log('hospitalization.kennel_deleted', $kennel, oldValues: [
                'code' => $originalCode,
                'name' => $kennel->name,
                'ward' => $kennel->ward,
            ]);
        });
    }

    /**
     * @param  list<int>  $orderedIds
     */
    public function reorderKennels(string $ward, array $orderedIds): void
    {
        $branchId = (int) $this->context->branchId();
        $ids = array_values(array_unique(array_map('intval', $orderedIds)));

        $validIds = Kennel::query()
            ->where('branch_id', $branchId)
            ->where('ward', $ward)
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $filteredOrder = array_values(array_intersect($ids, $validIds));
        if ($filteredOrder === []) {
            return;
        }

        DB::transaction(function () use ($branchId, $ward, $filteredOrder): void {
            foreach ($filteredOrder as $position => $kennelId) {
                Kennel::query()
                    ->where('branch_id', $branchId)
                    ->where('ward', $ward)
                    ->whereKey($kennelId)
                    ->update(['sort_order' => $position + 1]);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addFlowsheet(Hospitalization $hosp, array $data): HospitalizationFlowsheet
    {
        $entry = HospitalizationFlowsheet::query()->create([
            'clinic_id' => $hosp->clinic_id,
            'hospitalization_id' => $hosp->id,
            'recorded_at' => $data['recorded_at'] ?? now(),
            'temperature' => isset($data['temperature']) && $data['temperature'] !== '' ? (float) $data['temperature'] : null,
            'heart_rate' => isset($data['heart_rate']) && $data['heart_rate'] !== '' ? (int) $data['heart_rate'] : null,
            'respiratory_rate' => isset($data['respiratory_rate']) && $data['respiratory_rate'] !== '' ? (int) $data['respiratory_rate'] : null,
            'pain_score' => isset($data['pain_score']) && $data['pain_score'] !== '' ? (int) $data['pain_score'] : null,
            'appetite' => ($data['appetite'] ?? null) ?: null,
            'urination' => array_key_exists('urination', $data) && $data['urination'] !== null && $data['urination'] !== '' ? (bool) $data['urination'] : null,
            'defecation' => array_key_exists('defecation', $data) && $data['defecation'] !== null && $data['defecation'] !== '' ? (bool) $data['defecation'] : null,
            'vomiting' => (bool) ($data['vomiting'] ?? false),
            'observations' => ($data['observations'] ?? null) ?: null,
            'is_shared_with_owner' => (bool) ($data['is_shared_with_owner'] ?? false),
            'created_by' => auth()->id(),
        ]);

        $this->auditLogger->log('hospitalization.flowsheet_added', $hosp, newValues: ['flowsheet_id' => $entry->id]);

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function scheduleMedication(Hospitalization $hosp, array $data): HospitalizationMedication
    {
        return HospitalizationMedication::query()->create([
            'clinic_id' => $hosp->clinic_id,
            'hospitalization_id' => $hosp->id,
            'product_id' => ! empty($data['product_id']) ? (int) $data['product_id'] : null,
            'medication_name' => trim((string) $data['medication_name']),
            'dosage' => trim((string) $data['dosage']),
            'route' => ($data['route'] ?? null) ?: null,
            'scheduled_at' => $data['scheduled_at'],
            'status' => 'scheduled',
            'notes' => ($data['notes'] ?? null) ?: null,
            'created_by' => auth()->id(),
        ]);
    }

    public function markMedicationAdministered(HospitalizationMedication $medication): HospitalizationMedication
    {
        $medication->update([
            'status' => 'administered',
            'administered_at' => now(),
            'administered_by' => auth()->id(),
        ]);

        $this->auditLogger->log('hospitalization.med_administered', $medication, newValues: [
            'medication_name' => $medication->medication_name,
            'administered_at' => now()->toDateTimeString(),
        ]);

        return $medication;
    }

    public function discharge(Hospitalization $hosp, string $status, ?string $summary = null): Hospitalization
    {
        return DB::transaction(function () use ($hosp, $status, $summary): Hospitalization {
            $hosp->update([
                'status' => $status,
                'discharged_at' => now(),
                'discharge_summary' => $summary,
            ]);

            if ($hosp->kennel_id !== null) {
                Kennel::query()->whereKey($hosp->kennel_id)->update(['status' => 'cleaning']);
            }

            $this->auditLogger->log('hospitalization.discharged', $hosp, newValues: ['status' => $status]);

            return $hosp;
        });
    }
}
