<?php

namespace App\Modules\AuthRbac\Actions;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UpdateStaffUserAction
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly AuditLogger $auditLogger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(User $user, array $data): User
    {
        $clinicId = (int) $this->context->clinicId();
        $oldSnapshot = [
            'name' => $user->name,
            'email' => $user->email,
            'branch_id' => $user->default_branch_id,
            'is_active' => $user->is_active,
            'roles' => $user->getRoleNames()->values()->all(),
        ];

        return DB::transaction(function () use ($user, $data, $clinicId, $oldSnapshot): User {
            $payload = [
                'default_branch_id' => (int) $data['branch_id'],
                'name' => trim((string) $data['name']),
                'email' => mb_strtolower(trim((string) $data['email'])),
                'phone' => $data['phone'] ?? null,
                'professional_license' => $data['professional_license'] ?? null,
                'specialty' => $data['specialty'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? false),
            ];

            if (! empty($data['password'])) {
                $payload['password'] = Hash::make((string) $data['password']);
            }

            $user->update($payload);

            DB::table('clinic_user')->updateOrInsert(
                ['clinic_id' => $clinicId, 'user_id' => $user->id],
                [
                    'branch_id' => (int) $data['branch_id'],
                    'is_active' => $user->is_active,
                    'updated_by' => auth()->id(),
                    'updated_at' => now(),
                ]
            );

            setPermissionsTeamId($clinicId);
            $user->syncRoles([(string) $data['role']]);

            $this->auditLogger->log(
                event: 'user.updated',
                auditable: $user,
                oldValues: $oldSnapshot,
                newValues: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'branch_id' => $user->default_branch_id,
                    'is_active' => $user->is_active,
                    'roles' => [$data['role']],
                ],
                clinicId: $clinicId
            );

            return $user->fresh(['defaultBranch', 'roles']);
        });
    }
}
