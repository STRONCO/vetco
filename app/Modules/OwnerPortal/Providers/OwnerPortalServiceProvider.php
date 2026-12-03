<?php

namespace App\Modules\OwnerPortal\Providers;

use Illuminate\Support\ServiceProvider;

class OwnerPortalServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $routesPath = __DIR__.'/../Routes/portal.php';
        if (file_exists($routesPath)) {
            $this->loadRoutesFrom($routesPath);
        }
    }
}
