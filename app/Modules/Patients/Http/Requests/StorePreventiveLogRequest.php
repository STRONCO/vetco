<?php

namespace App\Modules\Patients\Http\Requests;

use App\Modules\Patients\Models\Patient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePreventiveLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Patient|null $patient */
        $patient = $this->route('patient');

        return $patient !== null && ($this->user()?->can('managePreventive', $patient) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'log_type' => ['required', Rule::in(['vaccine', 'deworming', 'weight'])],
            'applied_at' => ['required', 'date'],
            'next_due_at' => ['nullable', 'date', 'after_or_equal:applied_at'],
            'product_name' => ['required_unless:log_type,weight', 'nullable', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:100'],
            'batch_number' => ['nullable', 'string', 'max:80'],
            'weight_kg' => ['required_if:log_type,weight', 'nullable', 'numeric', 'min:0.001', 'max:1500'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_shared_with_owner' => ['nullable', 'boolean'],
        ];
    }
}
