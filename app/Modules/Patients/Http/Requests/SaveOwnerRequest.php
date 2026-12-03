<?php

namespace App\Modules\Patients\Http\Requests;

use App\Modules\Patients\Models\Owner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveOwnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Owner|null $owner */
        $owner = $this->route('owner');

        return $owner === null
            ? ($this->user()?->can('create', Owner::class) ?? false)
            : ($this->user()?->can('update', $owner) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Owner|null $owner */
        $owner = $this->route('owner');
        $portalEnabled = (bool) $this->boolean('portal_enabled');

        return [
            'full_name' => ['required', 'string', 'min:3', 'max:180'],
            'document_id' => ['nullable', 'string', 'max:50'],
            'phone' => ['required', 'string', 'min:7', 'max:30'],
            'secondary_phone' => ['nullable', 'string', 'max:30'],
            'email' => [
                $portalEnabled ? 'required' : 'nullable',
                'string',
                'email',
                'max:150',
                Rule::when(
                    $portalEnabled,
                    Rule::unique('users', 'email')->ignore($owner?->user_id)
                ),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:30'],
            'tax_name' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'portal_enabled' => ['nullable', 'boolean'],
            'portal_password' => [
                $portalEnabled && $owner?->user_id === null ? 'required' : 'nullable',
                'string',
                'min:8',
                'max:100',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'full_name.required' => 'El nombre completo del propietario es obligatorio.',
            'phone.required' => 'Ingresa un teléfono / WhatsApp de contacto.',
            'email.required' => 'Para activar el Portal de Propietarios debes ingresar un correo electrónico.',
            'email.unique' => 'Ese correo electrónico ya está registrado en otra cuenta de usuario.',
            'portal_password.required' => 'Define una contraseña inicial (mínimo 8 caracteres) para activar el Portal.',
        ];
    }
}
