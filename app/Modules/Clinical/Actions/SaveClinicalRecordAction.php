<?php

namespace App\Modules\Clinical\Actions;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Core\Support\AuditDiff;
use App\Core\Support\FolioGenerator;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Clinical\Models\ClinicalComplementaryExam;
use App\Modules\Clinical\Models\ClinicalOrganAssessment;
use App\Modules\Clinical\Models\ClinicalProblem;
use App\Modules\Clinical\Models\ClinicalRecord;
use App\Modules\Clinical\Models\ClinicalRecordRevision;
use App\Modules\Clinical\Models\ClinicalTreatment;
use App\Modules\Patients\Models\Patient;
use App\Modules\Patients\Models\PatientPreventiveLog;
use Illuminate\Support\Facades\DB;

class SaveClinicalRecordAction
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly FolioGenerator $folioGenerator,
        private readonly AuditLogger $auditLogger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?ClinicalRecord $record = null): ClinicalRecord
    {
        $clinicId = (int) $this->context->clinicId();
        $branchId = (int) $this->context->branchId();
        $isNew = $record === null;

        $patient = Patient::query()->findOrFail((int) $data['patient_id']);

        return DB::transaction(function () use ($data, $record, $clinicId, $branchId, $patient, $isNew): ClinicalRecord {
            $shareWithOwner = (bool) ($data['is_shared_with_owner'] ?? false);
            $weight = isset($data['patient_weight_kg']) && $data['patient_weight_kg'] !== ''
                ? (float) $data['patient_weight_kg']
                : null;

            $status = (string) ($data['status'] ?? 'finalized');
            $isDraft = $status === 'draft';

            $payload = [
                'clinic_id' => $clinicId,
                'branch_id' => $record?->branch_id ?? $branchId,
                'consultation_date' => $data['consultation_date'],
                'owner_id' => $patient->owner_id,
                'patient_id' => $patient->id,
                'appointment_id' => ! empty($data['appointment_id']) ? (int) $data['appointment_id'] : $record?->appointment_id,
                'veterinarian_id' => (int) $data['veterinarian_id'],
                'patient_weight_kg' => $weight,
                'vet_name_snapshot' => trim((string) ($data['vet_name_snapshot'] ?? $record?->vet_name_snapshot ?? auth()->user()?->name ?? '')),
                'vet_license_snapshot' => strtoupper(trim((string) ($data['vet_license_snapshot'] ?? $record?->vet_license_snapshot ?? auth()->user()?->professional_license ?? ''))),

                'anam_last_deworming' => $data['anam_last_deworming'] ?? null,
                'anam_vaccines' => $data['anam_vaccines'] ?? null,
                'anam_previous_illnesses' => $data['anam_previous_illnesses'] ?? null,
                'anam_previous_treatments' => $data['anam_previous_treatments'] ?? null,
                'anam_evolution' => $data['anam_evolution'] ?? null,
                'anam_feeding' => $data['anam_feeding'] ?? null,
                'anam_reproductive_history' => ($data['anam_reproductive_history'] ?? null) ?: null,
                'anam_last_heat' => $data['anam_last_heat'] ?? null,
                'anam_last_birth' => $data['anam_last_birth'] ?? null,

                'chief_complaint' => trim((string) ($data['chief_complaint'] ?? '')),

                'vital_fr' => $data['vital_fr'] ?? null,
                'vital_fc' => $data['vital_fc'] ?? null,
                'vital_temp' => isset($data['vital_temp']) && $data['vital_temp'] !== '' ? (float) $data['vital_temp'] : null,
                'vital_pulse' => $data['vital_pulse'] ?? null,
                'vital_tlc' => $data['vital_tlc'] ?? null,
                'vital_lymph_nodes' => $data['vital_lymph_nodes'] ?? null,
                'vital_mucous_membranes' => $data['vital_mucous_membranes'] ?? null,
                'vital_attitude' => ($data['vital_attitude'] ?? null) ?: null,
                'vital_attitude_notes' => $data['vital_attitude_notes'] ?? null,

                'organ_findings' => $data['organ_findings'] ?? null,
                'diagnostic_test_findings' => $data['diagnostic_test_findings'] ?? null,
                'final_diagnosis' => $data['final_diagnosis'] ?? null,

                'status' => $status,
                'is_shared_with_owner' => $shareWithOwner,
                'owner_summary' => $data['owner_summary'] ?? null,
                'shared_at' => $shareWithOwner ? ($record?->shared_at ?? now()) : null,
            ];

            $trackedClinicalKeys = [
                'consultation_date', 'patient_id', 'veterinarian_id', 'patient_weight_kg',
                'vet_name_snapshot', 'vet_license_snapshot', 'chief_complaint',
                'vital_fr', 'vital_fc', 'vital_temp', 'vital_attitude',
                'organ_findings', 'diagnostic_test_findings', 'final_diagnosis',
                'status', 'is_shared_with_owner', 'owner_summary',
            ];
            $clinicalBefore = $isNew ? [] : AuditDiff::snapshot($record, $trackedClinicalKeys);

            if ($isNew) {
                $consultDate = \Carbon\Carbon::parse((string) $data['consultation_date']);
                $payload['record_number'] = $this->folioGenerator->nextDaily(
                    clinicId: $clinicId,
                    docType: 'clinical_record',
                    prefix: 'HC',
                    date: $consultDate,
                    branchId: null,
                    padding: 3
                );
                $record = ClinicalRecord::query()->create($payload);
            } else {
                $record->update($payload);
                $record->refresh();
            }

            // Sincronizar Sección 5: 12 Órganos y Sistemas
            $organsInput = is_array($data['organs'] ?? null) ? $data['organs'] : [];
            ClinicalOrganAssessment::query()->where('clinical_record_id', $record->id)->delete();
            foreach (config('vetco.organ_systems', []) as $organ) {
                $status = $organsInput[$organ['key']] ?? 'NE';
                if (! in_array($status, ['N', 'AN', 'NE'], true)) {
                    $status = 'NE';
                }
                ClinicalOrganAssessment::query()->create([
                    'clinical_record_id' => $record->id,
                    'system_key' => $organ['key'],
                    'status' => $status,
                ]);
            }

            // Sincronizar Sección 6: Lista de Problemas y Diagnósticos Diferenciales
            ClinicalProblem::query()->where('clinical_record_id', $record->id)->delete();
            $sortOrder = 1;
            foreach ((array) ($data['problems'] ?? []) as $row) {
                $problem = trim((string) ($row['problem_description'] ?? ''));
                $diff = trim((string) ($row['differential_diagnosis'] ?? ''));
                if ($problem === '' && $diff === '') {
                    continue;
                }
                ClinicalProblem::query()->create([
                    'clinical_record_id' => $record->id,
                    'sort_order' => $sortOrder++,
                    'problem_description' => $problem !== '' ? $problem : null,
                    'differential_diagnosis' => $diff !== '' ? $diff : null,
                ]);
            }

            // Sincronizar Sección 7: 15 Exámenes Complementarios
            $allowedExamKeys = array_keys((array) config('vetco.complementary_exams', []));
            ClinicalComplementaryExam::query()->where('clinical_record_id', $record->id)->delete();
            foreach ((array) ($data['exams'] ?? []) as $examKey => $examData) {
                $examKeyStr = (string) $examKey;
                if ($allowedExamKeys !== [] && ! in_array($examKeyStr, $allowedExamKeys, true)) {
                    continue;
                }
                $checked = filter_var($examData['checked'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $note = trim((string) ($examData['note'] ?? ''));
                if (! $checked && $note === '') {
                    continue;
                }
                ClinicalComplementaryExam::query()->create([
                    'clinical_record_id' => $record->id,
                    'exam_key' => mb_substr($examKeyStr, 0, 40),
                    'is_requested' => true,
                    'result_status' => $note !== '' ? 'completed' : 'requested',
                    'notes' => $note !== '' ? $note : null,
                ]);
            }

            // Sincronizar Sección 8: Tratamientos
            ClinicalTreatment::query()->where('clinical_record_id', $record->id)->delete();
            $tOrder = 1;
            foreach ((array) ($data['treatments'] ?? []) as $row) {
                $product = trim((string) ($row['base_product'] ?? ''));
                if ($product === '') {
                    continue;
                }
                ClinicalTreatment::query()->create([
                    'clinical_record_id' => $record->id,
                    'sort_order' => $tOrder++,
                    'base_product' => $product,
                    'basic_dosage' => trim((string) ($row['basic_dosage'] ?? '')) ?: null,
                    'presentation' => trim((string) ($row['presentation'] ?? '')) ?: null,
                    'administration_route' => trim((string) ($row['administration_route'] ?? '')) ?: null,
                    'frequency_duration' => trim((string) ($row['frequency_duration'] ?? '')) ?: null,
                ]);
            }

            // Actualizar peso actual del paciente + log de peso
            if ($weight !== null && (float) $patient->current_weight_kg !== $weight) {
                $patient->update(['current_weight_kg' => $weight]);
                PatientPreventiveLog::query()->create([
                    'clinic_id' => $clinicId,
                    'patient_id' => $patient->id,
                    'clinical_record_id' => $record->id,
                    'log_type' => 'weight',
                    'applied_at' => $data['consultation_date'],
                    'weight_kg' => $weight,
                    'notes' => "Peso registrado en consulta {$record->record_number}",
                    'is_shared_with_owner' => true,
                ]);
            }

            // Completar cita vinculada si aplica (solo cuando la historia se finaliza)
            if (! $isDraft && ! empty($record->appointment_id) && ! empty($data['complete_linked_appointment'])) {
                Appointment::query()
                    ->whereKey($record->appointment_id)
                    ->whereIn('status', ['programada', 'confirmada', 'en_consulta'])
                    ->update(['status' => 'completada']);
            }

            // Guardar snapshot de versión en clinical_record_revisions (trazabilidad de ediciones)
            $nextVersion = ((int) ClinicalRecordRevision::query()
                ->where('clinical_record_id', $record->id)
                ->max('version_number')) + 1;

            $record->load(['organAssessments', 'problems', 'complementaryExams', 'treatments']);

            ClinicalRecordRevision::query()->create([
                'clinical_record_id' => $record->id,
                'version_number' => $nextVersion,
                'change_reason' => $isNew
                    ? ($isDraft ? 'Creación de borrador de historia clínica' : 'Creación de historia clínica')
                    : (trim((string) ($data['change_reason'] ?? '')) ?: ($isDraft ? 'Actualización de borrador' : 'Actualización clínica')),
                'snapshot_json' => [
                    'chief_complaint' => $record->chief_complaint,
                    'final_diagnosis' => $record->final_diagnosis,
                    'organ_findings' => $record->organ_findings,
                    'diagnostic_test_findings' => $record->diagnostic_test_findings,
                    'treatments_count' => $record->treatments->count(),
                    'is_shared_with_owner' => $record->is_shared_with_owner,
                ],
                'created_by' => auth()->id(),
                'created_at' => now(),
            ]);

            if ($isNew) {
                $this->auditLogger->log(
                    event: 'clinical_record.created',
                    auditable: $record,
                    newValues: array_filter([
                        'record_number' => $record->record_number,
                        'patient_id' => $record->patient_id,
                        'status' => $record->status,
                        'chief_complaint' => $record->chief_complaint,
                        'final_diagnosis' => $record->final_diagnosis,
                        'is_shared_with_owner' => $record->is_shared_with_owner,
                    ], static fn ($v): bool => $v !== null && $v !== '')
                );
            } else {
                $clinicalAfter = AuditDiff::snapshot($record, $trackedClinicalKeys);
                [$oldDiff, $newDiff] = AuditDiff::between($clinicalBefore, $clinicalAfter, $trackedClinicalKeys);
                $changeReason = trim((string) ($data['change_reason'] ?? ''));
                if ($changeReason !== '') {
                    $newDiff['change_reason'] = $changeReason;
                }
                if ($oldDiff === [] && $newDiff === []) {
                    $newDiff = [
                        'record_number' => $record->record_number,
                        'version' => $nextVersion,
                    ];
                }

                $this->auditLogger->log(
                    event: 'clinical_record.updated',
                    auditable: $record,
                    oldValues: $oldDiff ?: null,
                    newValues: $newDiff
                );
            }

            return $record;
        });
    }
}
