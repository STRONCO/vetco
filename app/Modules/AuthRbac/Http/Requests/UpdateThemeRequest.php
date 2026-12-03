<?php

namespace App\Modules\AuthRbac\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateThemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'theme' => ['nullable', 'required_without:accent', 'string', Rule::in(['dark', 'light', 'purple'])],
            'accent' => ['nullable', 'required_without:theme', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }
}
