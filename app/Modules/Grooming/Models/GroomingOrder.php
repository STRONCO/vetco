<?php

namespace App\Modules\Grooming\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Core\Concerns\HasMediaAttachments;
use App\Core\Concerns\HasUuid;
use App\Models\User;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\AuthRbac\Models\Branch;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class GroomingOrder extends Model
{
    use BelongsToClinic, HasAuditFields, HasMediaAttachments, HasUuid, SoftDeletes;

    public const STATUSES = [
        'scheduled' => 'Agendada',
        'checked_in' => 'Recibida',
        'in_progress' => 'En Proceso',
        'ready_for_pickup' => 'Lista para Entrega',
        'delivered' => 'Entregada',
        'cancelled' => 'Cancelada',
    ];

    protected $table = 'grooming_orders';

    protected $fillable = [
        'uuid',
        'clinic_id',
        'branch_id',
        'order_number',
        'owner_id',
        'patient_id',
        'appointment_id',
        'groomer_id',
        'scheduled_at',
        'checked_in_at',
        'completed_at',
        'delivered_at',
        'status',
        'coat_condition',
        'skin_findings',
        'style_instructions',
        'total_estimated',
        'is_shared_with_owner',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'completed_at' => 'datetime',
            'delivered_at' => 'datetime',
            'total_estimated' => 'decimal:2',
            'is_shared_with_owner' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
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

    public function groomer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'groomer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(GroomingOrderItem::class, 'grooming_order_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}

