<?php

namespace App\Modules\Billing\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashMovement extends Model
{
    public const UPDATED_AT = null;

    public const TYPES = [
        'cash_in' => 'Ingreso de efectivo',
        'cash_out' => 'Retiro a bóveda / caja fuerte',
        'expense' => 'Gasto menor en efectivo',
    ];

    protected $table = 'cash_movements';

    protected $fillable = [
        'clinic_id',
        'cash_register_session_id',
        'movement_type',
        'amount',
        'concept',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class, 'cash_register_session_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->movement_type] ?? ucfirst($this->movement_type);
    }
}
