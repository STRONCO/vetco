<?php

namespace App\Modules\AuthRbac\Http\Requests;

use App\Core\Context\ClinicContext;
use App\Models\User;
use App\Modules\AuthRbac\Support\RoleCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreStaffUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $clinicId = app(ClinicContext::class)->clinicId();
        $allowedRoles = array_keys(array_filter(
            RoleCatalog::definitions(),
            fn (array $def, string $key): bool => $def['staff'] && ($key !== RoleCatalog::SUPER_ADMIN || $this->user()?->hasRole(RoleCatalog::SUPER_ADMIN)),
            ARRAY_FILTER_USE_BOTH
        ));

        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', Rule::in($allowedRoles)],
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where('clinic_id', $clinicId),
            ],
            'professional_license' => ['nullable', 'string', 'max:60'],
            'specialty' => ['nullable', 'string', 'max:120'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre completo es obligatorio.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.unique' => 'Ya existe un usuario registrado con este correo.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
            'role.required' => 'Selecciona un rol para el usuario.',
            'branch_id.required' => 'Selecciona una sucursal.',
        ];
    }
}
