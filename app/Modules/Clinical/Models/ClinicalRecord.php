<?php

namespace App\Modules\Clinical\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Core\Concerns\HasMediaAttachments;
use App\Core\Concerns\HasUuid;
use App\Models\User;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\AuthRbac\Models\Branch;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClinicalRecord extends Model
{
    use BelongsToClinic, HasAuditFields, HasMediaAttachments, HasUuid, SoftDeletes;

    protected $table = 'clinical_records';

    protected $fillable = [
        'uuid',
        'clinic_id',
        'branch_id',
        'record_number',
        'consultation_date',
        'owner_id',
        'patient_id',
        'appointment_id',
        'veterinarian_id',
        'patient_weight_kg',
        'vet_name_snapshot',
        'vet_license_snapshot',
        'anam_last_deworming',
        'anam_vaccines',
        'anam_previous_illnesses',
        'anam_previous_treatments',
        'anam_evolution',
        'anam_feeding',
        'anam_reproductive_history',
        'anam_last_heat',
        'anam_last_birth',
        'chief_complaint',
        'vital_fr',
        'vital_fc',
        'vital_temp',
        'vital_pulse',
        'vital_tlc',
        'vital_lymph_nodes',
        'vital_mucous_membranes',
        'vital_attitude',
        'vital_attitude_notes',
        'organ_findings',
        'diagnostic_test_findings',
        'final_diagnosis',
        'status',
        'is_shared_with_owner',
        'owner_summary',
        'shared_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'consultation_date' => 'date',
            'patient_weight_kg' => 'decimal:3',
            'vital_temp' => 'decimal:1',
            'is_shared_with_owner' => 'boolean',
            'shared_at' => 'datetime',
        ];
    }

    public function formattedWeight(): ?string
    {
        return Patient::formatWeight($this->patient_weight_kg);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function veterinarian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'veterinarian_id');
    }

    public function organAssessments(): HasMany
    {
        return $this->hasMany(ClinicalOrganAssessment::class, 'clinical_record_id');
    }

    public function problems(): HasMany
    {
        return $this->hasMany(ClinicalProblem::class, 'clinical_record_id')->orderBy('sort_order');
    }

    public function complementaryExams(): HasMany
    {
        return $this->hasMany(ClinicalComplementaryExam::class, 'clinical_record_id');
    }

    public function treatments(): HasMany
    {
        return $this->hasMany(ClinicalTreatment::class, 'clinical_record_id')->orderBy('sort_order');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ClinicalRecordNote::class, 'clinical_record_id')->latest('id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ClinicalRecordRevision::class, 'clinical_record_id')->latest('version_number');
    }
}
