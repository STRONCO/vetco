<?php

namespace App\Modules\Hospitalization\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Modules\AuthRbac\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kennel extends Model
{
    use BelongsToClinic, HasAuditFields, SoftDeletes;

    public const WARDS = [
        'general' => 'General',
        'infectious' => 'Infecciosos / Aislamiento',
        'icu' => 'Cuidados Intensivos (UCI)',
        'feline' => 'Área Felina',
        'recovery' => 'Recuperación Post-Quirúrgica',
    ];

    public const STATUSES = [
        'available' => 'Disponible',
        'occupied' => 'Ocupada',
        'cleaning' => 'En Desinfección',
        'maintenance' => 'Mantenimiento',
    ];

    public const SIZES = [
        'small' => 'Chica (S)',
        'medium' => 'Mediana (M)',
        'large' => 'Grande (L)',
        'xl' => 'Extra Grande (XL)',
    ];

    protected $table = 'kennels';

    protected $fillable = [
        'clinic_id',
        'branch_id',
        'code',
        'name',
        'ward',
        'size',
        'daily_rate',
        'status',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'daily_rate' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function hospitalizations(): HasMany
    {
        return $this->hasMany(Hospitalization::class, 'kennel_id');
    }

    public function activeHospitalization(): HasOne
    {
        return $this->hasOne(Hospitalization::class, 'kennel_id')
            ->ofMany(
                ['admitted_at' => 'max', 'id' => 'max'],
                static fn ($query) => $query->where('status', 'admitted')
            );
    }

    public function wardLabel(): string
    {
        return self::WARDS[$this->ward] ?? ucfirst($this->ward);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}

