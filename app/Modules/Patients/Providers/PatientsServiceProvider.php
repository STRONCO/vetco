<?php

namespace App\Modules\Patients\Providers;

use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use App\Modules\Patients\Policies\OwnerPolicy;
use App\Modules\Patients\Policies\PatientPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class PatientsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $routesPath = __DIR__.'/../Routes/web.php';
        if (file_exists($routesPath)) {
            $this->loadRoutesFrom($routesPath);
        }

        Gate::policy(Owner::class, OwnerPolicy::class);
        Gate::policy(Patient::class, PatientPolicy::class);
    }
}
