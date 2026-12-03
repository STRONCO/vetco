<?php

namespace App\Modules\Appointments\Http\Requests;

use App\Modules\Appointments\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppointmentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Appointment|null $appointment */
        $appointment = $this->route('appointment');

        return $appointment !== null && ($this->user()?->can('update', $appointment) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_keys(Appointment::STATUSES))],
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
