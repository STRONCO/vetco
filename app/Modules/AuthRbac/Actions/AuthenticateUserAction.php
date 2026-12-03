<?php

namespace App\Modules\AuthRbac\Actions;

use App\Core\Services\AuditLogger;
use App\Models\User;
use App\Modules\AuthRbac\Http\Requests\LoginRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthenticateUserAction
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function execute(LoginRequest $request, string $expectedUserType = 'staff'): User
    {
        $request->ensureIsNotRateLimited();

        $credentials = [
            'email' => mb_strtolower(trim((string) $request->validated('email'))),
            'password' => (string) $request->validated('password'),
            'user_type' => $expectedUserType,
            'is_active' => true,
        ];

        $remember = (bool) $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($request->throttleKey(), 60);

            throw ValidationException::withMessages([
                'email' => 'Credenciales inválidas o cuenta sin acceso a este portal.',
            ]);
        }

        RateLimiter::clear($request->throttleKey());
        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $user->forceFill(['last_login_at' => now()])->save();

        $this->auditLogger->log(
            event: 'login',
            auditable: $user,
            newValues: ['user_type' => $expectedUserType],
            clinicId: $user->default_clinic_id
        );

        return $user;
    }
}
