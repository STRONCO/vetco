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
            'theme' => ['nullable', 'required_without_all:accent,font_size', 'string', Rule::in(['dark', 'light', 'purple'])],
            'accent' => ['nullable', 'required_without_all:theme,font_size', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'font_size' => ['nullable', 'required_without_all:theme,accent', 'string', Rule::in(['sm', 'md', 'lg', 'xl'])],
        ];
    }
}
