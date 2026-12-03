<?php

namespace App\Modules\Hospitalization\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HospitalizationFlowsheet extends Model
{
    use BelongsToClinic;

    protected $table = 'hospitalization_flowsheets';

    protected $fillable = [
        'clinic_id',
        'hospitalization_id',
        'recorded_at',
        'temperature',
        'heart_rate',
        'respiratory_rate',
        'pain_score',
        'appetite',
        'urination',
        'defecation',
        'vomiting',
        'observations',
        'is_shared_with_owner',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'temperature' => 'decimal:1',
            'urination' => 'boolean',
            'defecation' => 'boolean',
            'vomiting' => 'boolean',
            'is_shared_with_owner' => 'boolean',
        ];
    }

    public function hospitalization(): BelongsTo
    {
        return $this->belongsTo(Hospitalization::class, 'hospitalization_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

