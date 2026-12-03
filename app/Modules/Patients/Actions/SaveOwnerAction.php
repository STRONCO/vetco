<?php

namespace App\Modules\Patients\Actions;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Models\User;
use App\Modules\AuthRbac\Support\RoleCatalog;
use App\Modules\Patients\Models\Owner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SaveOwnerAction
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly AuditLogger $auditLogger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?Owner $owner = null): Owner
    {
        $clinicId = (int) $this->context->clinicId();
        $branchId = $this->context->branchId();
        $isNew = $owner === null;

        return DB::transaction(function () use ($data, $owner, $clinicId, $branchId, $isNew): Owner {
            $portalEnabled = (bool) ($data['portal_enabled'] ?? false);
            $userId = $owner?->user_id;

            if ($portalEnabled) {
                $email = mb_strtolower(trim((string) $data['email']));

                if ($userId === null) {
                    /** @var User $portalUser */
                    $portalUser = User::query()->create([
                        'default_clinic_id' => $clinicId,
                        'default_branch_id' => $branchId,
                        'name' => trim((string) $data['full_name']),
                        'email' => $email,
                        'password' => Hash::make((string) $data['portal_password']),
                        'phone' => trim((string) $data['phone']),
                        'user_type' => 'owner',
                        'ui_theme' => 'light',
                        'is_active' => true,
                    ]);
                    $portalUser->forceFill(['email_verified_at' => now()])->save();

                    DB::table('clinic_user')->updateOrInsert(
                        ['clinic_id' => $clinicId, 'user_id' => $portalUser->id],
                        [
                            'branch_id' => $branchId,
                            'is_active' => true,
                            'created_by' => auth()->id(),
                            'updated_by' => auth()->id(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );

                    setPermissionsTeamId($clinicId);
                    $portalUser->syncRoles([RoleCatalog::OWNER]);
                    $userId = $portalUser->id;
                } else {
                    $portalUser = User::query()->find($userId);
                    if ($portalUser !== null) {
                        $updates = [
                            'name' => trim((string) $data['full_name']),
                            'email' => $email,
                            'phone' => trim((string) $data['phone']),
                            'is_active' => true,
                        ];
                        if (! empty($data['portal_password'])) {
                            $updates['password'] = Hash::make((string) $data['portal_password']);
                        }
                        $portalUser->update($updates);
                    }
                }
            } elseif ($userId !== null) {
                User::query()->whereKey($userId)->update(['is_active' => false]);
            }

            $payload = [
                'clinic_id' => $clinicId,
                'user_id' => $userId,
                'full_name' => trim((string) $data['full_name']),
                'document_id' => ! empty($data['document_id']) ? strtoupper(trim((string) $data['document_id'])) : null,
                'phone' => trim((string) $data['phone']),
                'secondary_phone' => $data['secondary_phone'] ?? null,
                'email' => ! empty($data['email']) ? mb_strtolower(trim((string) $data['email'])) : null,
                'address' => $data['address'] ?? null,
                'tax_id' => ! empty($data['tax_id']) ? strtoupper(trim((string) $data['tax_id'])) : null,
                'tax_name' => $data['tax_name'] ?? null,
                'notes' => $data['notes'] ?? null,
                'portal_enabled' => $portalEnabled,
            ];

            if ($isNew) {
                $owner = Owner::query()->create($payload);
                $this->auditLogger->log('owner.created', $owner, newValues: ['full_name' => $owner->full_name, 'portal_enabled' => $portalEnabled]);
            } else {
                $old = ['full_name' => $owner->full_name, 'phone' => $owner->phone, 'portal_enabled' => $owner->portal_enabled];
                $owner->update($payload);
                $this->auditLogger->log('owner.updated', $owner, oldValues: $old, newValues: ['full_name' => $owner->full_name, 'phone' => $owner->phone, 'portal_enabled' => $portalEnabled]);
            }

            return $owner;
        });
    }
}
