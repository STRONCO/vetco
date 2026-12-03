<?php

namespace App\Modules\AuthRbac\Models;

use App\Core\Concerns\HasAuditFields;
use App\Core\Concerns\HasUuid;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Clinic extends Model
{
    use HasAuditFields, HasUuid, SoftDeletes;

    protected $table = 'clinics';

    protected $fillable = [
        'uuid',
        'name',
        'legal_name',
        'tax_id',
        'country_code',
        'phone',
        'email',
        'address',
        'timezone',
        'currency',
        'logo_path',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class, 'clinic_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'clinic_user')
            ->withPivot(['branch_id', 'is_active'])
            ->withTimestamps();
    }

    public function settings(): HasMany
    {
        return $this->hasMany(ClinicSetting::class, 'clinic_id');
    }
}
