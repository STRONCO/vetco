<?php

namespace App\Modules\Clinical\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalProblem extends Model
{
    public $timestamps = false;

    protected $table = 'clinical_problems';

    protected $fillable = [
        'clinical_record_id',
        'sort_order',
        'problem_description',
        'differential_diagnosis',
    ];

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class, 'clinical_record_id');
    }
}
