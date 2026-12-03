<?php

namespace App\Modules\Clinical\Policies;

use App\Models\User;
use App\Modules\Clinical\Models\ClinicalRecord;

class ClinicalRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff() && $user->can('clinical.records.view');
    }

    public function view(User $user, ClinicalRecord $record): bool
    {
        if ($user->isOwner()) {
            $record->loadMissing('owner');

            return $record->is_shared_with_owner && $record->owner?->user_id === $user->id;
        }

        // Todos los médicos autorizados de la misma clínica pueden consultar cualquier historia clínica de su clínica
        return $user->isStaff()
            && $user->belongsToClinic($record->clinic_id)
            && $user->can('clinical.records.view');
    }

    public function create(User $user): bool
    {
        return $user->isStaff() && $user->can('clinical.records.create');
    }

    public function update(User $user, ClinicalRecord $record): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($record->clinic_id)
            && $user->can('clinical.records.update');
    }

    public function print(User $user, ClinicalRecord $record): bool
    {
        if ($user->isOwner()) {
            return $this->view($user, $record);
        }

        return $user->isStaff()
            && $user->belongsToClinic($record->clinic_id)
            && $user->can('clinical.records.print');
    }

    public function shareToPortal(User $user, ClinicalRecord $record): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($record->clinic_id)
            && $user->can('clinical.records.share_portal');
    }

    public function manageNotes(User $user, ClinicalRecord $record): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($record->clinic_id)
            && $user->can('clinical.notes.manage');
    }

    public function manageAttachments(User $user, ClinicalRecord $record): bool
    {
        return $user->isStaff()
            && $user->belongsToClinic($record->clinic_id)
            && $user->can('clinical.attachments.manage');
    }
}
