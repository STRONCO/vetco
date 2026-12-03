<?php

namespace App\Modules\AuthRbac\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use BelongsToClinic, HasAuditFields, SoftDeletes;

    protected $table = 'branches';

    protected $fillable = [
        'clinic_id',
        'code',
        'name',
        'phone',
        'address',
        'google_maps_url',
        'is_main',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
