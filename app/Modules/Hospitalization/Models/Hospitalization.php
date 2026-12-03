<?php

namespace App\Modules\Hospitalization\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Core\Concerns\HasUuid;
use App\Models\User;
use App\Modules\AuthRbac\Models\Branch;
use App\Modules\Clinical\Models\ClinicalRecord;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Hospitalization extends Model
{
    use BelongsToClinic, HasAuditFields, HasUuid, SoftDeletes;

    public const TRIAGES = [
        'stable' => 'Estable',
        'guarded' => 'Reservado',
        'critical' => 'Crítico',
    ];

    public const STATUSES = [
        'admitted' => 'Internado',
        'discharged' => 'Alta Médica',
        'referred' => 'Referido',
        'deceased' => 'Fallecido',
        'cancelled' => 'Cancelado',
    ];

    protected $table = 'hospitalizations';

    protected $fillable = [
        'uuid',
        'clinic_id',
        'branch_id',
        'admission_number',
        'owner_id',
        'patient_id',
        'clinical_record_id',
        'kennel_id',
        'attending_vet_id',
        'admitted_at',
        'expected_discharge_at',
        'discharged_at',
        'triage_level',
        'status',
        'admission_reason',
        'diet_instructions',
        'discharge_summary',
        'is_shared_with_owner',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'admitted_at' => 'datetime',
            'expected_discharge_at' => 'datetime',
            'discharged_at' => 'datetime',
            'is_shared_with_owner' => 'boolean',
        ];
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

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class, 'clinical_record_id');
    }

    public function kennel(): BelongsTo
    {
        return $this->belongsTo(Kennel::class, 'kennel_id');
    }

    public function attendingVet(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attending_vet_id');
    }

    public function flowsheets(): HasMany
    {
        return $this->hasMany(HospitalizationFlowsheet::class, 'hospitalization_id')->latest('recorded_at');
    }

    public function medications(): HasMany
    {
        return $this->hasMany(HospitalizationMedication::class, 'hospitalization_id')->orderBy('scheduled_at');
    }

    public function triageLabel(): string
    {
        return self::TRIAGES[$this->triage_level] ?? ucfirst($this->triage_level);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}

