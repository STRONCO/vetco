<?php

namespace App\Modules\Clinical\Policies;

use App\Core\Models\MediaAttachment;
use App\Models\User;
use App\Modules\Clinical\Models\ClinicalRecord;
use App\Modules\Grooming\Models\GroomingOrder;

class MediaAttachmentPolicy
{
    public function view(User $user, MediaAttachment $attachment): bool
    {
        if ($user->isStaff()) {
            if (! $user->belongsToClinic($attachment->clinic_id)) {
                return false;
            }

            $parent = $attachment->attachable;
            if ($parent instanceof GroomingOrder) {
                return $user->can('grooming.orders.view') || $user->can('grooming.orders.manage');
            }

            return $user->can('clinical.records.view') || $user->can('clinical.attachments.manage');
        }

        if ($user->isOwner()) {
            if (! $attachment->is_shared_with_owner) {
                return false;
            }

            $parent = $attachment->attachable;
            if ($parent instanceof ClinicalRecord || $parent instanceof GroomingOrder) {
                $parent->loadMissing('owner');

                return $parent->owner?->user_id === $user->id;
            }
        }

        return false;
    }

    public function delete(User $user, MediaAttachment $attachment): bool
    {
        if (! $user->isStaff() || ! $user->belongsToClinic($attachment->clinic_id)) {
            return false;
        }

        $parent = $attachment->attachable;
        if ($parent instanceof GroomingOrder) {
            return $user->can('grooming.orders.manage');
        }

        return $user->can('clinical.attachments.manage');
    }
}
