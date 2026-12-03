<?php

namespace App\Core\Services;

use App\Core\Context\ClinicContext;
use App\Modules\AuthRbac\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        string $event,
        Model $auditable,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $clinicId = null
    ): AuditLog {
        $attrs = $auditable->getAttributes();
        $modelClinicId = array_key_exists('clinic_id', $attrs) && $attrs['clinic_id'] !== null
            ? (int) $attrs['clinic_id']
            : null;

        $resolvedClinicId = $clinicId
            ?? $modelClinicId
            ?? app(ClinicContext::class)->clinicId();

        return AuditLog::query()->create([
            'clinic_id' => $resolvedClinicId,
            'user_id' => Auth::id(),
            'event' => $event,
            'auditable_type' => $auditable->getMorphClass(),
            'auditable_id' => $auditable->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 500),
            'created_at' => now(),
        ]);
    }
}
