<?php

namespace App\Modules\Billing\Providers;

use App\Modules\Billing\Models\CashRegisterSession;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Policies\CashRegisterSessionPolicy;
use App\Modules\Billing\Policies\InvoicePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class BillingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $routesPath = __DIR__.'/../Routes/web.php';
        if (file_exists($routesPath)) {
            $this->loadRoutesFrom($routesPath);
        }

        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(CashRegisterSession::class, CashRegisterSessionPolicy::class);
    }
}
