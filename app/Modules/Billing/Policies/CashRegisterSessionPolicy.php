<?php

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Models\CashRegisterSession;

class CashRegisterSessionPolicy
{
    public function operate(User $user): bool
    {
        return $user->isStaff() && $user->can('billing.cash_register.operate');
    }

    public function close(User $user, CashRegisterSession $session): bool
    {
        if (! $user->isStaff() || ! $user->belongsToClinic($session->clinic_id)) {
            return false;
        }

        if ($user->can('billing.cash_register.close_any')) {
            return true;
        }

        return $user->can('billing.cash_register.operate') && (int) $session->opened_by === (int) $user->id;
    }
}
