<?php

use App\Modules\Appointments\Providers\AppointmentsServiceProvider;
use App\Modules\AuthRbac\Providers\AuthRbacServiceProvider;
use App\Modules\Billing\Providers\BillingServiceProvider;
use App\Modules\Clinical\Providers\ClinicalServiceProvider;
use App\Modules\Grooming\Providers\GroomingServiceProvider;
use App\Modules\Hospitalization\Providers\HospitalizationServiceProvider;
use App\Modules\Inventory\Providers\InventoryServiceProvider;
use App\Modules\OwnerPortal\Providers\OwnerPortalServiceProvider;
use App\Modules\Patients\Providers\PatientsServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    AuthRbacServiceProvider::class,
    PatientsServiceProvider::class,
    AppointmentsServiceProvider::class,
    ClinicalServiceProvider::class,
    InventoryServiceProvider::class,
    BillingServiceProvider::class,
    HospitalizationServiceProvider::class,
    GroomingServiceProvider::class,
    OwnerPortalServiceProvider::class,
];
