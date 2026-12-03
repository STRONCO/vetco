<?php

namespace App\Modules\AuthRbac\Policies;

use App\Models\User;
use App\Modules\AuthRbac\Models\Clinic;

class ClinicPolicy
{
    public function view(User $user, Clinic $clinic): bool
    {
        return $user->isStaff() && $user->belongsToClinic($clinic->id);
    }

    public function update(User $user, Clinic $clinic): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($clinic->id)
            && $user->can('core.clinic.manage');
    }
}
