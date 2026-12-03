<?php

namespace App\Core\Http\Middleware;

use App\Core\Context\ClinicContext;
use App\Modules\AuthRbac\Models\Branch;
use App\Modules\AuthRbac\Models\Clinic;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveClinicContext
{
    public function __construct(private readonly ClinicContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Tu cuenta se encuentra desactivada. Contacta al administrador.']);
        }

        $sessionClinicId = $request->session()->get('vetco.active_clinic_id');
        $clinic = null;

        if ($sessionClinicId !== null && $user->belongsToClinic((int) $sessionClinicId)) {
            $clinic = Clinic::query()->whereKey($sessionClinicId)->where('is_active', true)->first();
        }

        if ($clinic === null && $user->default_clinic_id !== null) {
            $clinic = Clinic::query()->whereKey($user->default_clinic_id)->where('is_active', true)->first();
        }

        if ($clinic === null) {
            $clinic = $user->clinics()->where('clinics.is_active', true)->first();
        }

        if ($clinic === null) {
            abort(403, 'No tienes una clínica activa asignada en VETCO.');
        }

        $sessionBranchId = $request->session()->get('vetco.active_branch_id');
        $branch = null;

        if ($sessionBranchId !== null) {
            $branch = Branch::query()
                ->where('clinic_id', $clinic->id)
                ->whereKey($sessionBranchId)
                ->where('is_active', true)
                ->first();
        }

        if ($branch === null && $user->default_branch_id !== null) {
            $branch = Branch::query()
                ->where('clinic_id', $clinic->id)
                ->whereKey($user->default_branch_id)
                ->where('is_active', true)
                ->first();
        }

        if ($branch === null) {
            $branch = Branch::query()
                ->where('clinic_id', $clinic->id)
                ->where('is_active', true)
                ->orderByDesc('is_main')
                ->first();
        }

        if ($branch === null && $user->isStaff()) {
            abort(403, 'La clínica no tiene ninguna sucursal activa configurada. Contacta al administrador.');
        }

        $request->session()->put('vetco.active_clinic_id', $clinic->id);
        if ($branch !== null) {
            $request->session()->put('vetco.active_branch_id', $branch->id);
        }

        $this->context->set($clinic, $branch);

        // Limpia relaciones de roles/permisos en caché del modelo para que refleje el equipo actual
        $user->unsetRelation('roles')->unsetRelation('permissions');

        View::share('currentClinic', $clinic);
        View::share('currentBranch', $branch);

        if ($user->isStaff() && ! $request->expectsJson()) {
            $navigation = app(\App\Core\Navigation\NavigationRegistry::class);
            $navGroups = $navigation->sidebarGroups($user);
            View::share('vetcoNavGroups', $navGroups);
            View::share('vetcoSubNav', $navigation->activeSubNav($navGroups, $request));
            View::share('vetcoBackNav', $navigation->backNavigationFor($request));
            View::share('vetcoTopbarAlerts', app(\App\Core\Services\TopbarNotificationService::class)->alertsFor($user));
        }

        return $next($request);
    }
}
