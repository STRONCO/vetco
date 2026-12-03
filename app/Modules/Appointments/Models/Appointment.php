<?php

namespace App\Modules\Appointments\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Core\Concerns\HasAuditFields;
use App\Core\Concerns\HasUuid;
use App\Models\User;
use App\Modules\AuthRbac\Models\Branch;
use App\Modules\Clinical\Models\ClinicalRecord;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Appointment extends Model
{
    use BelongsToClinic, HasAuditFields, HasUuid, SoftDeletes;

    public const STATUSES = [
        'programada' => 'Programada',
        'confirmada' => 'Confirmada',
        'en_consulta' => 'En consulta',
        'completada' => 'Completada',
        'no_asistio' => 'No asistió',
        'cancelada' => 'Cancelada',
    ];

    protected $table = 'appointments';

    protected $fillable = [
        'uuid',
        'calendar_share_token',
        'clinic_id',
        'branch_id',
        'owner_id',
        'patient_id',
        'veterinarian_id',
        'appointment_type_id',
        'scheduled_start',
        'scheduled_end',
        'duration_min',
        'priority',
        'status',
        'reason',
        'internal_notes',
        'cancellation_reason',
        'is_notified',
        'last_notified_channel',
        'last_notified_at',
        'is_shared_with_owner',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_start' => 'datetime',
            'scheduled_end' => 'datetime',
            'duration_min' => 'integer',
            'is_notified' => 'boolean',
            'last_notified_at' => 'datetime',
            'is_shared_with_owner' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $appointment): void {
            if (empty($appointment->calendar_share_token)) {
                $appointment->calendar_share_token = Str::random(32);
            }
        });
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

    public function veterinarian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'veterinarian_id');
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(AppointmentType::class, 'appointment_type_id');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(AppointmentReminder::class, 'appointment_id')->latest('sent_at');
    }

    public function clinicalRecord(): HasOne
    {
        return $this->hasOne(ClinicalRecord::class, 'appointment_id');
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, ['programada', 'confirmada'], true)
            && $this->scheduled_start !== null
            && $this->scheduled_start->isPast();
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function calendarShareUrl(): string
    {
        return route('appointments.calendar.share', ['token' => $this->calendar_share_token]);
    }
}
