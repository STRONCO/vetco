<?php

namespace App\Modules\Patients\Policies;

use App\Models\User;
use App\Modules\Patients\Models\Owner;

class OwnerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() && $user->can('patients.owners.view');
    }

    public function view(User $user, Owner $owner): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($owner->clinic_id)
            && $user->can('patients.owners.view');
    }

    public function create(User $user): bool
    {
        return $user->isStaff() && $user->can('patients.owners.manage');
    }

    public function update(User $user, Owner $owner): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($owner->clinic_id)
            && $user->can('patients.owners.manage');
    }

    public function delete(User $user, Owner $owner): bool
    {
        return $this->update($user, $owner);
    }
}
