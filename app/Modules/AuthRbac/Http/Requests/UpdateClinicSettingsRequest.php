<?php

namespace App\Modules\AuthRbac\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClinicSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() && $this->user()?->can('core.clinic.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'tax_id' => ['nullable', 'string', 'max:30'],
            'country_code' => ['required', 'string', 'max:5'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'timezone' => ['required', Rule::in(['America/Mexico_City', 'America/Cancun', 'America/Mazatlan', 'America/Tijuana'])],
            'currency' => ['required', Rule::in(['MXN', 'USD'])],
            'branch_name' => ['required', 'string', 'max:150'],
            'branch_address' => ['nullable', 'string', 'max:255'],
            'branch_google_maps_url' => ['nullable', 'url', 'max:500'],
            'whatsapp_reminder_template' => ['required', 'string', 'min:10', 'max:1000'],
            'auto_transition_in_progress' => ['nullable', 'boolean'],
            'prompt_complete_on_save' => ['nullable', 'boolean'],
        ];
    }
}

