<?php

namespace App\Modules\Billing\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use BelongsToClinic, SoftDeletes;

    public const METHODS = [
        'cash' => 'Efectivo',
        'debit_card' => 'Tarjeta Débito',
        'credit_card' => 'Tarjeta Crédito',
        'transfer' => 'Transferencia SPEI',
        'other' => 'Otro',
    ];

    protected $table = 'payments';

    protected $fillable = [
        'clinic_id',
        'invoice_id',
        'cash_register_session_id',
        'payment_method',
        'amount',
        'tendered_amount',
        'change_amount',
        'reference_number',
        'paid_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'tendered_amount' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class, 'cash_register_session_id');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->payment_method] ?? ucfirst($this->payment_method);
    }
}
