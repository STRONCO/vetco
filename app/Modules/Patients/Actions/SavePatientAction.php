<?php

namespace App\Modules\Patients\Actions;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Core\Services\MediaOptimizerService;
use App\Modules\Patients\Models\Patient;
use App\Modules\Patients\Models\PatientPreventiveLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SavePatientAction
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly AuditLogger $auditLogger,
        private readonly MediaOptimizerService $mediaOptimizer
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?Patient $patient = null, ?UploadedFile $avatarFile = null): Patient
    {
        $clinicId = (int) $this->context->clinicId();
        $isNew = $patient === null;

        return DB::transaction(function () use ($data, $patient, $clinicId, $isNew, $avatarFile): Patient {
            $previousWeight = $patient?->current_weight_kg;
            $newWeight = isset($data['current_weight_kg']) && $data['current_weight_kg'] !== ''
                ? (float) $data['current_weight_kg']
                : null;

            $microchip = isset($data['microchip_number']) && trim((string) $data['microchip_number']) !== ''
                ? strtoupper(trim((string) $data['microchip_number']))
                : null;
            $bloodType = isset($data['blood_type']) && trim((string) $data['blood_type']) !== ''
                ? trim((string) $data['blood_type'])
                : null;
            $isBirthDateEstimated = (bool) ($data['is_birth_date_estimated'] ?? false);
            $isDeceased = (bool) ($data['is_deceased'] ?? false);
            $deceasedAt = $isDeceased ? (($data['deceased_at'] ?? null) ?: today()->toDateString()) : null;

            $previousAvatarPath = $patient?->avatar_path;
            $avatarPath = $previousAvatarPath;
            $removeAvatar = (bool) ($data['remove_avatar'] ?? false);
            $pathToDeleteAfterSave = null;

            if ($avatarFile !== null) {
                $stored = $this->mediaOptimizer->storeOptimized($avatarFile, "patients/avatars/clinic-{$clinicId}", 'private');
                $avatarPath = $stored['file_path'];
                if ($previousAvatarPath && $previousAvatarPath !== $avatarPath) {
                    $pathToDeleteAfterSave = $previousAvatarPath;
                }
            } elseif ($removeAvatar && $previousAvatarPath) {
                $avatarPath = null;
                $pathToDeleteAfterSave = $previousAvatarPath;
            }

            $requestedMode = (string) ($data['card_visual_mode'] ?? '');
            if ($avatarPath === null) {
                $cardVisualMode = 'system';
            } elseif (in_array($requestedMode, ['system', 'photo'], true)) {
                $cardVisualMode = $requestedMode;
            } elseif ($avatarFile !== null) {
                $cardVisualMode = 'photo';
            } else {
                $cardVisualMode = $patient?->card_visual_mode ?: 'system';
            }

            $payload = [
                'clinic_id' => $clinicId,
                'owner_id' => (int) $data['owner_id'],
                'name' => trim((string) $data['name']),
                'species' => trim((string) $data['species']),
                'breed' => ($data['breed'] ?? null) ?: null,
                'sex' => (string) $data['sex'],
                'birth_date' => ($data['birth_date'] ?? null) ?: null,
                'is_birth_date_estimated' => $isBirthDateEstimated,
                'color' => ($data['color'] ?? null) ?: null,
                'current_weight_kg' => $newWeight,
                'microchip_number' => $microchip,
                'reproductive_status' => (string) ($data['reproductive_status'] ?? 'Sin especificar'),
                'blood_type' => $bloodType,
                'allergies' => ($data['allergies'] ?? null) ?: null,
                'chronic_conditions' => ($data['chronic_conditions'] ?? null) ?: null,
                'avatar_path' => $avatarPath,
                'card_visual_mode' => $cardVisualMode,
                'is_deceased' => $isDeceased,
                'deceased_at' => $deceasedAt,
            ];

            if ($isNew) {
                $patient = Patient::query()->create($payload);
                $this->auditLogger->log('patient.created', $patient, newValues: array_filter([
                    'name' => $patient->name,
                    'species' => $patient->species,
                    'microchip_number' => $patient->microchip_number,
                    'blood_type' => $patient->blood_type,
                ], static fn ($v): bool => $v !== null && $v !== ''));
            } else {
                $trackedKeys = [
                    'owner_id', 'name', 'species', 'breed', 'sex', 'birth_date', 'is_birth_date_estimated',
                    'color', 'current_weight_kg', 'microchip_number', 'reproductive_status', 'blood_type',
                    'allergies', 'chronic_conditions', 'card_visual_mode', 'is_deceased', 'deceased_at',
                ];
                $oldSnapshot = [];
                foreach ($trackedKeys as $key) {
                    $val = $patient->{$key};
                    $oldSnapshot[$key] = $val instanceof \Carbon\CarbonInterface ? $val->toDateString() : $val;
                }

                $patient->update($payload);
                $patient->refresh();

                $oldDiff = [];
                $newDiff = [];
                foreach ($trackedKeys as $key) {
                    $newVal = $patient->{$key};
                    $normalizedNew = $newVal instanceof \Carbon\CarbonInterface ? $newVal->toDateString() : $newVal;
                    if ((string) ($oldSnapshot[$key] ?? '') !== (string) ($normalizedNew ?? '')) {
                        $oldDiff[$key] = $oldSnapshot[$key];
                        $newDiff[$key] = $normalizedNew;
                    }
                }
                if ($avatarFile !== null) {
                    $newDiff['avatar'] = 'Foto actualizada';
                } elseif ($removeAvatar) {
                    $newDiff['avatar'] = 'Foto eliminada';
                }

                $this->auditLogger->log(
                    'patient.updated',
                    $patient,
                    oldValues: $oldDiff ?: null,
                    newValues: $newDiff ?: ['name' => $patient->name]
                );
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

            if ($pathToDeleteAfterSave !== null) {
                DB::afterCommit(static function () use ($pathToDeleteAfterSave): void {
                    Storage::disk('private')->delete($pathToDeleteAfterSave);
                });
            }

            return $patient;
        });
    }
}
