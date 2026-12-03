<?php

namespace App\Modules\Billing\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Core\Concerns\HasUuid;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\AuthRbac\Models\Branch;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use BelongsToClinic, HasAuditFields, HasUuid, SoftDeletes;

    public const STATUSES = [
        'draft' => 'Borrador',
        'pending' => 'Pendiente',
        'partial' => 'Pago parcial',
        'paid' => 'Pagada',
        'voided' => 'Anulada',
    ];

    protected $table = 'invoices';

    protected $fillable = [
        'uuid',
        'clinic_id',
        'branch_id',
        'cash_register_session_id',
        'invoice_number',
        'document_type',
        'owner_id',
        'patient_id',
        'appointment_id',
        'issued_at',
        'due_at',
        'subtotal',
        'discount_total',
        'tax_total',
        'total',
        'paid_total',
        'status',
        'cfdi_uuid',
        'cfdi_use',
        'payment_form_code',
        'void_reason',
        'voided_at',
        'is_shared_with_owner',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'due_at' => 'date',
            'voided_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_total' => 'decimal:2',
            'is_shared_with_owner' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function cashRegisterSession(): BelongsTo
    {
        return $this->belongsTo(CashRegisterSession::class, 'cash_register_session_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class, 'owner_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'invoice_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function balanceDue(): float
    {
        return max(0.0, round((float) $this->total - (float) $this->paid_total, 2));
    }
}
