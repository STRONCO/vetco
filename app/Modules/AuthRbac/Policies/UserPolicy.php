<?php

namespace App\Modules\AuthRbac\Policies;

use App\Core\Context\ClinicContext;
use App\Models\User;
use App\Modules\AuthRbac\Support\RoleCatalog;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isStaff() && $actor->can('core.users.manage');
    }

    public function create(User $actor): bool
    {
        return $actor->isStaff() && $actor->can('core.users.manage');
    }

    public function update(User $actor, User $target): bool
    {
        if (! $actor->isStaff() || ! $actor->can('core.users.manage')) {
            return false;
        }

        $clinicId = app(ClinicContext::class)->clinicId();
        if ($clinicId === null || ! $target->belongsToClinic($clinicId)) {
            return false;
        }

        if ($target->hasRole(RoleCatalog::SUPER_ADMIN) && ! $actor->hasRole(RoleCatalog::SUPER_ADMIN)) {
            return false;
        }

        return true;
    }

    public function delete(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return false;
        }

        return $this->update($actor, $target);
    }
}
