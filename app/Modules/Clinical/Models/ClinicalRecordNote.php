<?php

namespace App\Modules\Clinical\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClinicalRecordNote extends Model
{
    use BelongsToClinic, HasAuditFields, SoftDeletes;

    public const TYPES = [
        'evolution' => 'Nota de Evolución',
        'addendum' => 'Anexo / Aclaración',
        'lab_interpretation' => 'Interpretación de Laboratorio',
        'owner_instruction' => 'Indicaciones para el Propietario',
    ];

    protected $table = 'clinical_record_notes';

    protected $fillable = [
        'clinic_id',
        'clinical_record_id',
        'note_type',
        'title',
        'body',
        'is_shared_with_owner',
        'shared_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_shared_with_owner' => 'boolean',
            'shared_at' => 'datetime',
        ];
    }

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class, 'clinical_record_id');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->note_type] ?? ucfirst($this->note_type);
    }
}
