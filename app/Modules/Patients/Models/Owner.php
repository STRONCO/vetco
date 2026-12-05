<?php

namespace App\Modules\Patients\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Core\Concerns\HasUuid;
use App\Models\User;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Clinical\Models\ClinicalRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Owner extends Model
{
    use BelongsToClinic, HasAuditFields, HasUuid, SoftDeletes;

    protected $table = 'owners';

    protected $fillable = [
        'uuid',
        'clinic_id',
        'user_id',
        'full_name',
        'document_id',
        'phone',
        'secondary_phone',
        'email',
        'address',
        'tax_id',
        'tax_name',
        'tax_regime',
        'tax_postal_code',
        'notes',
        'portal_enabled',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'portal_enabled' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('owners.is_active', true);
    }

    public function portalUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class, 'owner_id')->orderBy('name');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'owner_id');
    }

    public function clinicalRecords(): HasMany
    {
        return $this->hasMany(ClinicalRecord::class, 'owner_id');
    }
}
