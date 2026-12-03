<?php

namespace App\Modules\Clinical\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalOrganAssessment extends Model
{
    public $timestamps = false;

    protected $table = 'clinical_organ_assessments';

    protected $fillable = [
        'clinical_record_id',
        'system_key',
        'status',
        'notes',
    ];

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class, 'clinical_record_id');
    }
}
