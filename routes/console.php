<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('vetco:reset-data {--force : Confirmar vaciado de datos operativos}', function (): int {
    if (! $this->option('force')) {
        $this->error('Por seguridad debes pasar --force para ejecutar el vaciado de datos operativos.');

        return self::FAILURE;
    }

    $tablesToTruncate = [
        // Estética
        'grooming_order_items',
        'grooming_orders',
        'grooming_services',
        // Hospitalización
        'hospitalization_medications',
        'hospitalization_flowsheets',
        'hospitalizations',
        'kennels',
        // Caja, POS y Facturación
        'payments',
        'invoice_items',
        'invoices',
        'cash_movements',
        'cash_register_sessions',
        // Inventario y Farmacia
        'purchase_order_items',
        'purchase_orders',
        'inventory_movements',
        'product_batches',
        'products',
        'suppliers',
        'product_categories',
        // Historias Clínicas y Cartilla
        'patient_preventive_logs',
        'clinical_record_revisions',
        'clinical_record_notes',
        'clinical_treatments',
        'clinical_complementary_exams',
        'clinical_problems',
        'clinical_organ_assessments',
        'clinical_records',
        // Agenda
        'appointment_reminders',
        'appointments',
        // Pacientes y Propietarios
        'patients',
        'owners',
        // Adjuntos, Auditoría, Secuencias y Sesiones
        'media_attachments',
        'audit_logs',
        'document_sequences',
        'sessions',
        'password_reset_tokens',
        'jobs',
        'job_batches',
        'failed_jobs',
    ];

    Schema::disableForeignKeyConstraints();

    try {
        foreach ($tablesToTruncate as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }

        // Eliminar únicamente cuentas tipo propietario (owner) para no dejar huérfanos
        $ownerUserIds = DB::table('users')
            ->where('user_type', 'owner')
            ->pluck('id')
            ->all();

        if ($ownerUserIds !== []) {
            DB::table('model_has_roles')
                ->where('model_type', App\Models\User::class)
                ->whereIn('model_id', $ownerUserIds)
                ->delete();
            DB::table('model_has_permissions')
                ->where('model_type', App\Models\User::class)
                ->whereIn('model_id', $ownerUserIds)
                ->delete();
            DB::table('clinic_user')->whereIn('user_id', $ownerUserIds)->delete();
            DB::table('users')->whereIn('id', $ownerUserIds)->delete();
        }
    } finally {
        Schema::enableForeignKeyConstraints();
    }

    // Limpiar adjuntos privados demo (sin tocar public/images/species/)
    $privateClinicsDir = storage_path('app/private/clinics');
    if (File::isDirectory($privateClinicsDir)) {
        File::deleteDirectory($privateClinicsDir);
    }

    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Artisan::call('cache:clear');
    Artisan::call('view:clear');

    $this->info('VETCO vaciado a 0 correctamente. Conservados: grabados de especies, clínica/sucursal, ajustes, roles/permisos, personal staff, tipos de cita y caja base.');

    return self::SUCCESS;
})->purpose('Vacía todos los datos operativos a 0 conservando grabados de especies, clínica, roles/permisos y personal staff');
