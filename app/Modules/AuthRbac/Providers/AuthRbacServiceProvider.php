<?php

namespace App\Modules\AuthRbac\Providers;

use App\Models\User;
use App\Modules\AuthRbac\Models\Clinic;
use App\Modules\AuthRbac\Policies\ClinicPolicy;
use App\Modules\AuthRbac\Policies\RolePolicy;
use App\Modules\AuthRbac\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AuthRbacServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Routes/web.php');

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Clinic::class, ClinicPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
    }
}
