<?php

namespace App\Modules\Patients\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Core\Concerns\HasMediaAttachments;
use App\Core\Concerns\HasUuid;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Clinical\Models\ClinicalRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Patient extends Model
{
    use BelongsToClinic, HasAuditFields, HasMediaAttachments, HasUuid, SoftDeletes;

    protected $table = 'patients';

    protected $fillable = [
        'uuid',
        'clinic_id',
        'owner_id',
        'name',
        'species',
        'breed',
        'sex',
        'birth_date',
        'is_birth_date_estimated',
        'color',
        'current_weight_kg',
        'microchip_number',
        'reproductive_status',
        'blood_type',
        'allergies',
        'chronic_conditions',
        'avatar_path',
        'is_deceased',
        'deceased_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'deceased_at' => 'date',
            'is_birth_date_estimated' => 'boolean',
            'is_deceased' => 'boolean',
            'current_weight_kg' => 'decimal:2',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function preventiveLogs(): HasMany
    {
        return $this->hasMany(PatientPreventiveLog::class, 'patient_id')->latest('applied_at')->latest('id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'patient_id')->latest('scheduled_start');
    }

    public function clinicalRecords(): HasMany
    {
        return $this->hasMany(ClinicalRecord::class, 'patient_id')->latest('consultation_date')->latest('id');
    }

    public function ageLabel(): string
    {
        if ($this->birth_date === null) {
            return 'Sin fecha de nac.';
        }

        $diff = $this->birth_date->diff(now());
        if ($diff->y >= 1) {
            $years = $diff->y === 1 ? '1 año' : "{$diff->y} años";

            return $diff->m > 0 ? "{$years}, {$diff->m} m" : $years;
        }
        if ($diff->m >= 1) {
            return $diff->m === 1 ? '1 mes' : "{$diff->m} meses";
        }

        return max(1, $diff->d).' días';
    }
}
