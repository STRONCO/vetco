<?php

namespace App\Modules\Patients\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Modules\Clinical\Models\ClinicalRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientPreventiveLog extends Model
{
    use BelongsToClinic, HasAuditFields, SoftDeletes;

    protected $table = 'patient_preventive_logs';

    protected $fillable = [
        'clinic_id',
        'patient_id',
        'clinical_record_id',
        'product_id',
        'log_type',
        'applied_at',
        'next_due_at',
        'product_name',
        'brand',
        'batch_number',
        'weight_kg',
        'notes',
        'is_shared_with_owner',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'applied_at' => 'date',
            'next_due_at' => 'date',
            'weight_kg' => 'decimal:3',
            'is_shared_with_owner' => 'boolean',
        ];
    }

    public function formattedWeight(): ?string
    {
        return Patient::formatWeight($this->weight_kg);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class, 'clinical_record_id');
    }
}
