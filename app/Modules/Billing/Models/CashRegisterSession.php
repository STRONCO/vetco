<?php

namespace App\Modules\Billing\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Models\User;
use App\Modules\AuthRbac\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashRegisterSession extends Model
{
    use BelongsToClinic;

    protected $table = 'cash_register_sessions';

    protected $fillable = [
        'clinic_id',
        'branch_id',
        'cash_register_id',
        'opened_by',
        'closed_by',
        'opened_at',
        'closed_at',
        'opening_amount',
        'expected_closing_amount',
        'actual_closing_amount',
        'difference_amount',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_amount' => 'decimal:2',
            'expected_closing_amount' => 'decimal:2',
            'actual_closing_amount' => 'decimal:2',
            'difference_amount' => 'decimal:2',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function cashRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class, 'cash_register_id');
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class, 'cash_register_session_id')->latest('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'cash_register_session_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'cash_register_session_id');
    }
}
