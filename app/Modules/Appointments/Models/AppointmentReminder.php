<?php

namespace App\Modules\Appointments\Models;

use App\Core\Concerns\BelongsToClinic;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentReminder extends Model
{
    public const UPDATED_AT = null;

    public const CREATED_AT = null;

    protected $table = 'appointment_reminders';

    protected $fillable = [
        'clinic_id',
        'appointment_id',
        'channel',
        'recipient',
        'message_body',
        'calendar_url_included',
        'sent_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'calendar_url_included' => 'boolean',
            'sent_at' => 'datetime',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
