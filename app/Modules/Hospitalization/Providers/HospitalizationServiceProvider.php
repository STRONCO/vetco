<?php

namespace App\Modules\Hospitalization\Providers;

use App\Modules\Hospitalization\Models\Hospitalization;
use App\Modules\Hospitalization\Policies\HospitalizationPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class HospitalizationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $routesPath = __DIR__.'/../Routes/web.php';
        if (file_exists($routesPath)) {
            $this->loadRoutesFrom($routesPath);
        }

        Gate::policy(Hospitalization::class, HospitalizationPolicy::class);
    }
}
