<?php

namespace App\Modules\Appointments\Http\Requests;

use App\Core\Context\ClinicContext;
use App\Modules\Appointments\Models\Appointment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Appointment|null $appointment */
        $appointment = $this->route('appointment');

        return $appointment === null
            ? ($this->user()?->can('create', Appointment::class) ?? false)
            : ($this->user()?->can('update', $appointment) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $clinicId = app(ClinicContext::class)->clinicId();

        return [
            'patient_id' => ['required', 'integer', Rule::exists('patients', 'id')->where('clinic_id', $clinicId)->whereNull('deleted_at')],
            'veterinarian_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'appointment_type_id' => ['required', 'integer', Rule::exists('appointment_types', 'id')->where('clinic_id', $clinicId)],
            'scheduled_date' => ['required', 'date'],
            'scheduled_time' => ['required', 'date_format:H:i'],
            'duration_min' => ['required', 'integer', Rule::in([15, 20, 30, 45, 60, 90, 120])],
            'priority' => ['required', Rule::in(['normal', 'urgente'])],
            'status' => ['required', Rule::in(array_keys(Appointment::STATUSES))],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
            'internal_notes' => ['nullable', 'string', 'max:1500'],
            'is_shared_with_owner' => ['nullable', 'boolean'],
            'allow_overlap' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'patient_id.required' => 'Selecciona un paciente para la cita.',
            'appointment_type_id.required' => 'Selecciona el tipo de cita.',
            'scheduled_date.required' => 'Selecciona la fecha de la cita.',
            'scheduled_time.required' => 'Indica la hora de inicio (HH:MM).',
            'reason.required' => 'Describe el motivo de la cita.',
        ];
    }
}
