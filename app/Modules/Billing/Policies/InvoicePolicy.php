<?php

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Models\Invoice;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() && ($user->can('billing.invoices.create') || $user->can('billing.reports.view'));
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->isOwner()) {
            $invoice->loadMissing('owner');

            return $invoice->is_shared_with_owner && $invoice->owner?->user_id === $user->id;
        }

        return $user->isStaff()
            && $user->belongsToClinic($invoice->clinic_id)
            && ($user->can('billing.invoices.create') || $user->can('billing.reports.view'));
    }

    public function create(User $user): bool
    {
        return $user->isStaff() && $user->can('billing.invoices.create');
    }

    public function void(User $user, Invoice $invoice): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($invoice->clinic_id)
            && $user->can('billing.invoices.void');
    }
}
