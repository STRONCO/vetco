<?php

namespace App\Modules\Clinical\Providers;

use App\Core\Models\MediaAttachment;
use App\Modules\Clinical\Models\ClinicalRecord;
use App\Modules\Clinical\Policies\ClinicalRecordPolicy;
use App\Modules\Clinical\Policies\MediaAttachmentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class ClinicalServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $routesPath = __DIR__.'/../Routes/web.php';
        if (file_exists($routesPath)) {
            $this->loadRoutesFrom($routesPath);
        }

        Gate::policy(ClinicalRecord::class, ClinicalRecordPolicy::class);
        Gate::policy(MediaAttachment::class, MediaAttachmentPolicy::class);
    }
}
