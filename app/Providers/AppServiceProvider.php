<?php

namespace App\Providers;

use App\Core\Context\ClinicContext;
use App\Modules\AuthRbac\Support\RoleCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ClinicContext::class, fn (): ClinicContext => new ClinicContext());
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
        Model::preventAccessingMissingAttributes(! $this->app->isProduction());

        Gate::before(function ($user, string $ability): ?bool {
            if (! method_exists($user, 'hasRole')) {
                return null;
            }

            // Super Admin tiene acceso total al sistema administrativo (nunca cruza hacia el portal del propietario si no corresponde)
            if ($user->isStaff() && $user->hasRole(RoleCatalog::SUPER_ADMIN)) {
                return true;
            }

            return null;
        });
    }
}
