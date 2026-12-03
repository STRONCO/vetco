<?php

namespace App\Modules\AuthRbac\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Http\Controllers\Controller;
use App\Modules\AuthRbac\Actions\UpdateRolePermissionsAction;
use App\Modules\AuthRbac\Http\Requests\UpdateRolePermissionsRequest;
use App\Modules\AuthRbac\Support\PermissionCatalog;
use App\Modules\AuthRbac\Support\RoleCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RoleManagementController extends Controller
{
    public function index(ClinicContext $context): View
    {
        $this->authorize('viewAny', Role::class);

        $clinicId = (int) $context->clinicId();
        $roles = Role::query()
            ->with('permissions:id,name')
            ->where('clinic_id', $clinicId)
            ->orderBy('id')
            ->get();

        $permissionGroups = PermissionCatalog::grouped();
        $roleDefinitions = RoleCatalog::definitions();

        return view('modules.auth.roles.index', compact('roles', 'permissionGroups', 'roleDefinitions'));
    }

    public function update(
        UpdateRolePermissionsRequest $request,
        Role $role,
        UpdateRolePermissionsAction $action
    ): RedirectResponse {
        $action->execute($role, $request->validated('permissions', []));

        return redirect()->route('app.roles.index')
            ->with('toast', ['type' => 'success', 'message' => 'Permisos del rol actualizados correctamente.']);
    }
}
