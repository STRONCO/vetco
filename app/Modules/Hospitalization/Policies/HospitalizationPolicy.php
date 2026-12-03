<?php

namespace App\Modules\Hospitalization\Policies;

use App\Models\User;
use App\Modules\Hospitalization\Models\Hospitalization;

class HospitalizationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() && $user->can('hospitalization.view');
    }

    public function view(User $user, Hospitalization $hospitalization): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($hospitalization->clinic_id)
            && $user->can('hospitalization.view');
    }

    public function admit(User $user): bool
    {
        return $user->isStaff() && $user->can('hospitalization.admit');
    }

    public function manageKennels(User $user): bool
    {
        return $user->isStaff() && $user->can('hospitalization.kennels.manage');
    }

    public function changeKennelStatus(User $user): bool
    {
        return $user->isStaff()
            && ($user->can('hospitalization.kennels.manage') || $user->can('hospitalization.admit'));
    }

    public function manageFlowsheet(User $user, Hospitalization $hospitalization): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($hospitalization->clinic_id)
            && $user->can('hospitalization.flowsheet.manage');
    }

    public function administerMeds(User $user, Hospitalization $hospitalization): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($hospitalization->clinic_id)
            && $user->can('hospitalization.meds.administer');
    }

    public function discharge(User $user, Hospitalization $hospitalization): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($hospitalization->clinic_id)
            && $user->can('hospitalization.discharge');
    }
}

