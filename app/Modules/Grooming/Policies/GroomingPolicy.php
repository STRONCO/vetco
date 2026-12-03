<?php

namespace App\Modules\Grooming\Policies;

use App\Models\User;
use App\Modules\Grooming\Models\GroomingOrder;
use App\Modules\Grooming\Models\GroomingService;

class GroomingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() && $user->can('grooming.orders.view');
    }

    public function view(User $user, GroomingOrder $order): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($order->clinic_id)
            && $user->can('grooming.orders.view');
    }

    public function manageOrders(User $user, ?GroomingOrder $order = null): bool
    {
        if (! $user->isStaff() || ! $user->can('grooming.orders.manage')) {
            return false;
        }

        return $order === null || $user->belongsToClinic($order->clinic_id);
    }

    public function manageServices(User $user, ?GroomingService $service = null): bool
    {
        if (! $user->isStaff() || ! $user->can('grooming.services.manage')) {
            return false;
        }

        return $service === null || $user->belongsToClinic($service->clinic_id);
    }
}

