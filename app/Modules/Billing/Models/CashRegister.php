<?php

namespace App\Modules\Billing\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Modules\AuthRbac\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CashRegister extends Model
{
    use BelongsToClinic, HasAuditFields, SoftDeletes;

    protected $table = 'cash_registers';

    protected $fillable = [
        'clinic_id',
        'branch_id',
        'name',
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

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(CashRegisterSession::class, 'cash_register_id')->latest('id');
    }
}
