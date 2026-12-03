<?php

namespace App\Modules\Clinical\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalRecordRevision extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'clinical_record_revisions';

    protected $fillable = [
        'clinical_record_id',
        'version_number',
        'change_reason',
        'snapshot_json',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'snapshot_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class, 'clinical_record_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
