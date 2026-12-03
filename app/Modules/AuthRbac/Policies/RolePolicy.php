<?php

namespace App\Modules\AuthRbac\Policies;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() && $user->can('core.roles.manage');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->isStaff() && $user->can('core.roles.manage');
    }
}
