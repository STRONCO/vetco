<?php

namespace Database\Seeders;

use App\Modules\AuthRbac\Models\Clinic;
use App\Modules\AuthRbac\Support\PermissionCatalog;
use App\Modules\AuthRbac\Support\RoleCatalog;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionCatalog::allNames() as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        $clinics = Clinic::query()->get();

        foreach ($clinics as $clinic) {
            $this->seedRolesForClinic($clinic->id);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function seedRolesForClinic(int $clinicId): void
    {
        setPermissionsTeamId($clinicId);

        foreach (RoleCatalog::definitions() as $roleName => $definition) {
            /** @var Role $role */
            $role = Role::query()->firstOrCreate([
                'clinic_id' => $clinicId,
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($definition['permissions']);
        }
    }
}
