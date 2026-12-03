<?php

namespace App\Modules\Appointments\Policies;

use App\Models\User;
use App\Modules\Appointments\Models\Appointment;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() && $user->can('appointments.view');
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($appointment->clinic_id)
            && $user->can('appointments.view');
    }

    public function create(User $user): bool
    {
        return $user->isStaff() && $user->can('appointments.create');
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($appointment->clinic_id)
            && $user->can('appointments.update');
    }

    public function remind(User $user, Appointment $appointment): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($appointment->clinic_id)
            && $user->can('appointments.remind');
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($appointment->clinic_id)
            && $user->can('appointments.cancel');
    }
}
