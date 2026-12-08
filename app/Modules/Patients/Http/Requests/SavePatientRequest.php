<?php

namespace App\Modules\Patients\Http\Requests;

use App\Core\Context\ClinicContext;
use App\Modules\Patients\Models\Patient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
        /** @var Patient|null $patient */
        $patient = $this->route('patient');

        return [
            'owner_id' => ['required', 'integer', Rule::exists('owners', 'id')->where('clinic_id', $clinicId)->whereNull('deleted_at')],
            'name' => ['required', 'string', 'min:1', 'max:120'],
            'species' => ['required', 'string', 'max:60'],
            'breed' => ['nullable', 'string', 'max:100'],
            'sex' => ['required', Rule::in(['Macho', 'Hembra', 'Sin especificar'])],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'is_birth_date_estimated' => ['nullable', 'boolean'],
            'color' => ['nullable', 'string', 'max:100'],
            'current_weight_kg' => ['nullable', 'numeric', 'min:0.001', 'max:1500'],
            'microchip_number' => [
                'nullable',
                'string',
                'max:60',
                Rule::unique('patients', 'microchip_number')
                    ->where('clinic_id', $clinicId)
                    ->whereNull('deleted_at')
                    ->ignore($patient?->id),
            ],
            'reproductive_status' => ['required', Rule::in(['Entero', 'Esterilizado', 'Sin especificar'])],
            'blood_type' => ['nullable', 'string', 'max:30'],
            'allergies' => ['nullable', 'string', 'max:1500'],
            'chronic_conditions' => ['nullable', 'string', 'max:1500'],
            'is_deceased' => ['nullable', 'boolean'],
            'deceased_at' => ['nullable', 'date', 'before_or_equal:today'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remove_avatar' => ['nullable', 'boolean'],
            'card_visual_mode' => ['nullable', Rule::in(['system', 'photo'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $clinicId = (int) app(ClinicContext::class)->clinicId();
            /** @var Patient|null $patient */
            $patient = $this->route('patient');
            $ownerId = (int) $this->input('owner_id');
            $name = mb_strtolower(trim((string) $this->input('name')));
            $species = mb_strtolower(trim((string) $this->input('species')));

            if ($ownerId > 0 && $name !== '' && $species !== '') {
                $duplicateExists = Patient::query()
                    ->where('clinic_id', $clinicId)
                    ->where('owner_id', $ownerId)
                    ->where('is_active', true)
                    ->whereRaw('LOWER(TRIM(name)) = ?', [$name])
                    ->whereRaw('LOWER(TRIM(species)) = ?', [$species])
                    ->when($patient !== null, fn ($q) => $q->whereKeyNot($patient->id))
                    ->exists();

                if ($duplicateExists) {
                    $validator->errors()->add(
                        'name',
                        'Este propietario ya tiene un paciente activo registrado con el mismo nombre y especie.'
                    );
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'microchip_number.unique' => 'Ese número de microchip ya está registrado en otro paciente de esta clínica.',
            'avatar.image' => 'La foto de la mascota debe ser una imagen válida (JPG, PNG o WebP).',
            'avatar.max' => 'La foto de la mascota no puede superar los 5 MB.',
        ];
    }
}
