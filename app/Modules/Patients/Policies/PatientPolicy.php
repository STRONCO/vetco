<?php

namespace App\Modules\Patients\Policies;

use App\Models\User;
use App\Modules\Patients\Models\Patient;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() && $user->can('patients.patients.view');
    }

    public function view(User $user, Patient $patient): bool
    {
        if ($user->isOwner()) {
            return $patient->owner?->user_id === $user->id;
        }

        return $user->isStaff()
            && $user->belongsToClinic($patient->clinic_id)
            && $user->can('patients.patients.view');
    }

    public function create(User $user): bool
    {
        return $user->isStaff() && $user->can('patients.patients.manage');
    }

    public function update(User $user, Patient $patient): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($patient->clinic_id)
            && $user->can('patients.patients.manage');
    }

    public function managePreventive(User $user, Patient $patient): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($patient->clinic_id)
            && $user->can('patients.preventive.manage');
    }
}
