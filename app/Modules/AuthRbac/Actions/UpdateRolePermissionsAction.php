<?php

namespace App\Modules\AuthRbac\Actions;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Modules\AuthRbac\Support\RoleCatalog;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UpdateRolePermissionsAction
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly AuditLogger $auditLogger
    ) {}

    /**
     * @param  list<string>  $permissions
     */
    public function execute(Role $role, array $permissions): Role
    {
        $clinicId = (int) $this->context->clinicId();

        if ((int) $role->clinic_id !== $clinicId) {
            abort(403, 'El rol no pertenece a la clínica activa.');
        }

        if ($role->name === RoleCatalog::SUPER_ADMIN) {
            throw ValidationException::withMessages([
                'permissions' => 'El rol Super Administrador mantiene acceso integral protegido.',
            ]);
        }

        if ($role->name === RoleCatalog::OWNER) {
            throw ValidationException::withMessages([
                'permissions' => 'El rol Propietario (Portal) está aislado permanentemente con acceso exclusivo al portal.',
            ]);
        }

        // Nunca asignar permiso de portal a un rol de personal interno
        $permissions = array_values(array_filter(
            $permissions,
            static fn (string $perm): bool => $perm !== 'portal.access'
        ));

        $oldPermissions = $role->permissions()->pluck('name')->sort()->values()->all();
        $role->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->auditLogger->log(
            event: 'role.permissions_updated',
            auditable: $role,
            oldValues: ['permissions' => $oldPermissions],
            newValues: ['permissions' => collect($permissions)->sort()->values()->all()],
            clinicId: $clinicId
        );

        return $role->fresh('permissions');
    }
}
