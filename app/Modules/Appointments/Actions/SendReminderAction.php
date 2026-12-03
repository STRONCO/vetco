<?php

namespace App\Modules\Appointments\Actions;

use App\Core\Services\AuditLogger;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Models\AppointmentReminder;
use Illuminate\Support\Facades\DB;

class SendReminderAction
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function execute(Appointment $appointment, string $channel, ?string $messageBody = null): AppointmentReminder
    {
        $appointment->loadMissing('owner');

        return DB::transaction(function () use ($appointment, $channel, $messageBody): AppointmentReminder {
            $recipient = match ($channel) {
                'email' => $appointment->owner?->email,
                default => $appointment->owner?->phone,
            };

            $reminder = AppointmentReminder::query()->create([
                'clinic_id' => $appointment->clinic_id,
                'appointment_id' => $appointment->id,
                'channel' => $channel,
                'recipient' => $recipient,
                'message_body' => $messageBody,
                'calendar_url_included' => true,
                'sent_at' => now(),
                'created_by' => auth()->id(),
            ]);

            $appointment->update([
                'is_notified' => true,
                'last_notified_channel' => $channel,
                'last_notified_at' => now(),
            ]);

            $this->auditLogger->log('appointment.reminded', $appointment, newValues: [
                'channel' => $channel,
                'recipient' => $recipient,
            ]);

            return $reminder;
        });
    }
}
