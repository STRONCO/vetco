<?php

namespace App\Modules\AuthRbac\Actions;

use App\Core\Context\ClinicContext;
use App\Core\Services\AuditLogger;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CreateStaffUserAction
{
    public function __construct(
        private readonly ClinicContext $context,
        private readonly AuditLogger $auditLogger
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): User
    {
        $clinicId = (int) $this->context->clinicId();

        return DB::transaction(function () use ($data, $clinicId): User {
            /** @var User $user */
            $user = User::query()->create([
                'default_clinic_id' => $clinicId,
                'default_branch_id' => (int) $data['branch_id'],
                'name' => trim((string) $data['name']),
                'email' => mb_strtolower(trim((string) $data['email'])),
                'password' => Hash::make((string) $data['password']),
                'phone' => $data['phone'] ?? null,
                'user_type' => 'staff',
                'professional_license' => $data['professional_license'] ?? null,
                'specialty' => $data['specialty'] ?? null,
                'ui_theme' => 'dark',
                'preferred_agenda_view' => 'day',
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            DB::table('clinic_user')->insert([
                'clinic_id' => $clinicId,
                'branch_id' => (int) $data['branch_id'],
                'user_id' => $user->id,
                'is_active' => $user->is_active,
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            setPermissionsTeamId($clinicId);
            $user->syncRoles([(string) $data['role']]);

            $this->auditLogger->log(
                event: 'user.created',
                auditable: $user,
                newValues: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $data['role'],
                    'branch_id' => (int) $data['branch_id'],
                    'is_active' => $user->is_active,
                ],
                clinicId: $clinicId
            );

            return $user;
        });
    }
}
