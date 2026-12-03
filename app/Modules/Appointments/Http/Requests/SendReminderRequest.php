<?php

namespace App\Modules\Appointments\Http\Requests;

use App\Modules\Appointments\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendReminderRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Appointment|null $appointment */
        $appointment = $this->route('appointment');

        return $appointment !== null && ($this->user()?->can('remind', $appointment) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'channel' => ['required', Rule::in(['whatsapp', 'email', 'gcal_link', 'manual'])],
            'message_body' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
