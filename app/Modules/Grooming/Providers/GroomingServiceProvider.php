<?php

namespace App\Modules\Grooming\Providers;

use App\Modules\Grooming\Models\GroomingOrder;
use App\Modules\Grooming\Models\GroomingService;
use App\Modules\Grooming\Policies\GroomingPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class GroomingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(GroomingOrder::class, GroomingPolicy::class);
        Gate::policy(GroomingService::class, GroomingPolicy::class);

        $routesPath = __DIR__.'/../Routes/web.php';
        if (file_exists($routesPath)) {
            $this->loadRoutesFrom($routesPath);
        }
    }
}
