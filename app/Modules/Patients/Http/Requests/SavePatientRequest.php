<?php

namespace App\Modules\Patients\Http\Requests;

use App\Core\Context\ClinicContext;
use App\Modules\Patients\Models\Patient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Patient|null $patient */
        $patient = $this->route('patient');

        return $patient === null
            ? ($this->user()?->can('create', Patient::class) ?? false)
            : ($this->user()?->can('update', $patient) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $clinicId = app(ClinicContext::class)->clinicId();

        return [
            'owner_id' => ['required', 'integer', Rule::exists('owners', 'id')->where('clinic_id', $clinicId)->whereNull('deleted_at')],
            'name' => ['required', 'string', 'min:1', 'max:120'],
            'species' => ['required', 'string', 'max:60'],
            'breed' => ['nullable', 'string', 'max:100'],
            'sex' => ['required', Rule::in(['Macho', 'Hembra', 'Sin especificar'])],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'color' => ['nullable', 'string', 'max:100'],
            'current_weight_kg' => ['nullable', 'numeric', 'min:0.01', 'max:1500'],
            'microchip_number' => ['nullable', 'string', 'max:60'],
            'reproductive_status' => ['required', Rule::in(['Entero', 'Esterilizado', 'Sin especificar'])],
            'allergies' => ['nullable', 'string', 'max:1500'],
            'chronic_conditions' => ['nullable', 'string', 'max:1500'],
        ];
    }
}
