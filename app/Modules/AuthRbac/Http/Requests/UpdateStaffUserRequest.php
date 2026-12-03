<?php

namespace App\Modules\AuthRbac\Http\Requests;

use App\Core\Context\ClinicContext;
use App\Models\User;
use App\Modules\AuthRbac\Support\RoleCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateStaffUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $target */
        $target = $this->route('user');

        return $target !== null && ($this->user()?->can('update', $target) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $clinicId = app(ClinicContext::class)->clinicId();
        /** @var User $target */
        $target = $this->route('user');

        $allowedRoles = array_keys(array_filter(
            RoleCatalog::definitions(),
            fn (array $def, string $key): bool => $def['staff'] && ($key !== RoleCatalog::SUPER_ADMIN || $this->user()?->hasRole(RoleCatalog::SUPER_ADMIN)),
            ARRAY_FILTER_USE_BOTH
        ));

        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($target->id)],
            'password' => ['nullable', 'string', 'confirmed', Password::min(8)->mixedCase()->numbers()],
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
            'name.min' => 'El nombre completo debe tener al menos 3 caracteres.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Ya existe otro usuario registrado con este correo.',
            'password.confirmed' => 'La confirmación de la nueva contraseña no coincide.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'role.required' => 'Selecciona un rol para el usuario.',
            'role.in' => 'El rol seleccionado no es válido.',
            'branch_id.required' => 'Selecciona una sucursal.',
        ];
    }
}
