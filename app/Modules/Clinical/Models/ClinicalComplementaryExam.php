<?php

namespace App\Modules\Clinical\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalComplementaryExam extends Model
{
    public $timestamps = false;

    protected $table = 'clinical_complementary_exams';

    protected $fillable = [
        'clinical_record_id',
        'exam_key',
        'is_requested',
        'result_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_requested' => 'boolean',
        ];
    }

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class, 'clinical_record_id');
    }
}
