<?php

namespace App\Modules\AuthRbac\Http\Controllers;

use App\Core\Context\ClinicContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\AuthRbac\Actions\CreateStaffUserAction;
use App\Modules\AuthRbac\Actions\UpdateStaffUserAction;
use App\Modules\AuthRbac\Http\Requests\StoreStaffUserRequest;
use App\Modules\AuthRbac\Http\Requests\UpdateStaffUserRequest;
use App\Modules\AuthRbac\Models\Branch;
use App\Modules\AuthRbac\Support\RoleCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request, ClinicContext $context): View
    {
        $this->authorize('viewAny', User::class);

        $clinicId = (int) $context->clinicId();
        $search = trim((string) $request->string('q'));
        $roleFilter = trim((string) $request->string('role'));

        $users = User::query()
            ->with(['defaultBranch:id,name,code', 'roles:id,name'])
            ->where('user_type', 'staff')
            ->whereHas('clinics', fn ($q) => $q->where('clinics.id', $clinicId))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('professional_license', 'like', "%{$search}%");
                });
            })
            ->when($roleFilter !== '', function ($query) use ($roleFilter): void {
                $query->whereHas('roles', fn ($r) => $r->where('name', $roleFilter));
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $branches = Branch::query()->where('is_active', true)->orderByDesc('is_main')->orderBy('name')->get(['id', 'name', 'code']);
        $staffRoles = collect(RoleCatalog::definitions())
            ->filter(fn (array $def, string $key): bool => $def['staff'] && ($key !== RoleCatalog::SUPER_ADMIN || $request->user()->hasRole(RoleCatalog::SUPER_ADMIN)));

        return view('modules.auth.users.index', compact('users', 'branches', 'staffRoles', 'search', 'roleFilter'));
    }

    public function store(StoreStaffUserRequest $request, CreateStaffUserAction $action): RedirectResponse
    {
        $action->execute($request->validated());

        return redirect()->route('app.users.index')
            ->with('toast', ['type' => 'success', 'message' => 'Usuario creado y asignado correctamente.']);
    }

    public function update(UpdateStaffUserRequest $request, User $user, UpdateStaffUserAction $action): RedirectResponse
    {
        $action->execute($user, $request->validated());

        return redirect()->route('app.users.index')
            ->with('toast', ['type' => 'success', 'message' => "Usuario {$user->name} actualizado."]);
    }
}
