<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Core\Context\ClinicContext;
use App\Modules\Clinical\Models\ClinicalRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveClinicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ClinicalRecord|null $record */
        $record = $this->route('record');

        return $record === null
            ? ($this->user()?->can('create', ClinicalRecord::class) ?? false)
            : ($this->user()?->can('update', $record) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $clinicId = app(ClinicContext::class)->clinicId();
        $isDraft = $this->input('status') === 'draft';

        return [
            'consultation_date' => ['required', 'date'],
            'patient_id' => ['required', 'integer', Rule::exists('patients', 'id')->where('clinic_id', $clinicId)->whereNull('deleted_at')],
            'appointment_id' => ['nullable', 'integer', Rule::exists('appointments', 'id')->where('clinic_id', $clinicId)->whereNull('deleted_at')],
            'veterinarian_id' => ['required', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'patient_weight_kg' => ['nullable', 'numeric', 'min:0.001', 'max:1500'],
            'vet_name_snapshot' => [$isDraft ? 'nullable' : 'required', 'string', 'max:150'],
            'vet_license_snapshot' => [$isDraft ? 'nullable' : 'required', 'string', 'max:60'],

            // Sección 2: Anamnésicos
            'anam_last_deworming' => ['nullable', 'string', 'max:255'],
            'anam_vaccines' => ['nullable', 'string', 'max:255'],
            'anam_previous_illnesses' => ['nullable', 'string', 'max:3000'],
            'anam_previous_treatments' => ['nullable', 'string', 'max:3000'],
            'anam_evolution' => ['nullable', 'string', 'max:3000'],
            'anam_feeding' => ['nullable', 'string', 'max:2000'],
            'anam_reproductive_history' => ['nullable', Rule::in(['Entero', 'Esterilizado', 'Sin especificar'])],
            'anam_last_heat' => ['nullable', 'string', 'max:100'],
            'anam_last_birth' => ['nullable', 'string', 'max:100'],

            // Sección 3: Motivo
            'chief_complaint' => $isDraft
                ? ['nullable', 'string', 'max:4000']
                : ['required', 'string', 'min:3', 'max:4000'],

            // Sección 4: Constantes Fisiológicas
            'vital_fr' => ['nullable', 'string', 'max:30'],
            'vital_fc' => ['nullable', 'string', 'max:30'],
            'vital_temp' => ['nullable', 'numeric', 'min:30', 'max:45'],
            'vital_pulse' => ['nullable', 'string', 'max:120'],
            'vital_tlc' => ['nullable', 'string', 'max:60'],
            'vital_lymph_nodes' => ['nullable', 'string', 'max:150'],
            'vital_mucous_membranes' => ['nullable', 'string', 'max:150'],
            'vital_attitude' => ['nullable', Rule::in(['Alerta', 'Letárgico', 'Estuporoso', 'Comatoso', 'Otro'])],
            'vital_attitude_notes' => ['nullable', 'string', 'max:255'],

            // Sección 5: Órganos y Sistemas
            'organs' => ['nullable', 'array'],
            'organs.*' => ['nullable', Rule::in(['N', 'AN', 'NE'])],
            'organ_findings' => ['nullable', 'string', 'max:5000'],

            // Sección 6: Problemas y Diferenciales
            'problems' => ['nullable', 'array'],
            'problems.*.problem_description' => ['nullable', 'string', 'max:255'],
            'problems.*.differential_diagnosis' => ['nullable', 'string', 'max:255'],

            // Sección 7: Exámenes Complementarios
            'exams' => ['nullable', 'array'],
            'exams.*.checked' => ['nullable', 'boolean'],
            'exams.*.note' => ['nullable', 'string', 'max:255'],
            'diagnostic_test_findings' => ['nullable', 'string', 'max:5000'],

            // Sección 8: Diagnóstico Final, Tratamientos y Portal
            'final_diagnosis' => ['nullable', 'string', 'max:4000'],
            'treatments' => ['nullable', 'array'],
            'treatments.*.base_product' => ['nullable', 'string', 'max:180'],
            'treatments.*.basic_dosage' => ['nullable', 'string', 'max:120'],
            'treatments.*.presentation' => ['nullable', 'string', 'max:120'],
            'treatments.*.administration_route' => ['nullable', 'string', 'max:80'],
            'treatments.*.frequency_duration' => ['nullable', 'string', 'max:180'],

            'status' => ['nullable', Rule::in(['draft', 'finalized'])],
            'is_shared_with_owner' => ['nullable', 'boolean'],
            'owner_summary' => ['nullable', 'string', 'max:3000'],
            'change_reason' => ['nullable', 'string', 'max:255'],
            'complete_linked_appointment' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'patient_id.required' => 'Selecciona el paciente para la historia clínica.',
            'consultation_date.required' => 'Selecciona la fecha de la consulta.',
            'chief_complaint.required' => 'Describe el motivo de consulta.',
            'vet_name_snapshot.required' => 'Indica el nombre del médico veterinario responsable.',
            'vet_license_snapshot.required' => 'Indica la matrícula o cédula profesional del médico.',
        ];
    }
}
