<?php

namespace App\Modules\AuthRbac\Http\Controllers;

use App\Core\Services\AuditLogger;
use App\Http\Controllers\Controller;
use App\Modules\AuthRbac\Actions\AuthenticateUserAction;
use App\Modules\AuthRbac\Http\Requests\LoginRequest;
use App\Modules\AuthRbac\Http\Requests\UpdateThemeRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('modules.auth.login', ['portalMode' => false]);
    }

    public function showPortalLogin(): View
    {
        return view('modules.auth.login', ['portalMode' => true]);
    }

    public function login(LoginRequest $request, AuthenticateUserAction $action): RedirectResponse
    {
        $action->execute($request, 'staff');

        return redirect()->intended(route('app.dashboard'));
    }

    public function portalLogin(LoginRequest $request, AuthenticateUserAction $action): RedirectResponse
    {
        $action->execute($request, 'owner');

        return redirect()->intended(route('portal.dashboard'));
    }

    public function logout(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        $wasOwner = $user?->isOwner() ?? false;

        if ($user !== null) {
            $auditLogger->log('logout', $user, clinicId: $user->default_clinic_id);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($wasOwner ? 'portal.login' : 'login')
            ->with('toast', ['type' => 'success', 'message' => 'Sesión cerrada correctamente.']);
    }

    public function updateTheme(UpdateThemeRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $updates = [];

        if (! empty($validated['theme'])) {
            if ($validated['theme'] === 'purple') {
                $updates['ui_theme'] = 'dark';
                $updates['ui_accent'] = '#a855f7';
            } else {
                $updates['ui_theme'] = (string) $validated['theme'];
            }
        }

        if (! empty($validated['accent'])) {
            $updates['ui_accent'] = strtolower((string) $validated['accent']);
        }

        if (! empty($validated['font_size'])) {
            $updates['ui_font_size'] = strtolower((string) $validated['font_size']);
        }

        if ($updates !== []) {
            $user->forceFill($updates)->save();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'theme' => $user->resolvedUiTheme(),
                'accent' => $user->resolvedUiAccent(),
                'font_size' => $user->resolvedUiFontSize(),
            ]);
        }

        return back()->with('toast', ['type' => 'success', 'message' => 'Apariencia actualizada.']);
    }
}
