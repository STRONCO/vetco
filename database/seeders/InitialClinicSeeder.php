<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\AuthRbac\Models\Branch;
use App\Modules\AuthRbac\Models\Clinic;
use App\Modules\AuthRbac\Models\ClinicSetting;
use App\Modules\AuthRbac\Support\RoleCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class InitialClinicSeeder extends Seeder
{
    public function run(): void
    {
        $clinic = Clinic::query()->firstOrCreate(
            ['email' => 'contacto@vetco.mx'],
            [
                'uuid' => (string) Str::uuid(),
                'name' => 'VETCO Clínica Veterinaria',
                'legal_name' => 'VETCO Servicios Veterinarios Integrales',
                'country_code' => '52',
                'phone' => '6183678303',
                'address' => 'Av. 20 de Noviembre #410, Zona Centro, Durango, Dgo.',
                'timezone' => 'America/Mexico_City',
                'currency' => 'MXN',
                'is_active' => true,
            ]
        );

        $branch = Branch::query()->withoutGlobalScopes()->firstOrCreate(
            ['clinic_id' => $clinic->id, 'code' => 'SUC-01'],
            [
                'name' => 'Sucursal Matriz',
                'phone' => '6183678303',
                'address' => 'Av. 20 de Noviembre #410, Zona Centro, Durango, Dgo.',
                'is_main' => true,
                'is_active' => true,
            ]
        );

        // 1. Seed permisos y roles para la clínica
        (new RolesAndPermissionsSeeder())->run();
        setPermissionsTeamId($clinic->id);

        // 2. Configuración base de la clínica
        $defaultSettings = [
            'whatsapp_reminder_template' => ['value' => config('vetco.default_whatsapp_template'), 'type' => 'string'],
            'auto_transition_in_progress' => ['value' => '1', 'type' => 'boolean'],
            'prompt_complete_on_save' => ['value' => '1', 'type' => 'boolean'],
            'clinical_record_prefix' => ['value' => 'HC', 'type' => 'string'],
            'invoice_prefix' => ['value' => 'FAC', 'type' => 'string'],
        ];

        foreach ($defaultSettings as $key => $cfg) {
            ClinicSetting::query()->withoutGlobalScopes()->firstOrCreate(
                ['clinic_id' => $clinic->id, 'setting_key' => $key],
                ['setting_value' => $cfg['value'], 'value_type' => $cfg['type']]
            );
        }

        // 3. Catálogo inicial de tipos de cita
        foreach (config('vetco.default_appointment_types', []) as $type) {
            DB::table('appointment_types')->updateOrInsert(
                ['clinic_id' => $clinic->id, 'name' => $type['name']],
                [
                    'default_duration_min' => $type['duration'],
                    'color_hex' => $type['color'],
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // 4. Caja registradora inicial
        DB::table('cash_registers')->updateOrInsert(
            ['branch_id' => $branch->id, 'name' => 'Caja Recepción 1'],
            [
                'clinic_id' => $clinic->id,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // 5. Usuarios base genéricos (1 cuenta por cada rol con contraseña Vetco2026!)
        $staffAccounts = [
            [
                'email' => 'admin@vetco.mx',
                'name' => 'Super Administrador VETCO',
                'password' => 'Vetco2026!',
                'phone' => '6183678303',
                'user_type' => 'staff',
                'professional_license' => null,
                'specialty' => 'Dirección General',
                'role' => RoleCatalog::SUPER_ADMIN,
            ],
            [
                'email' => 'administracion@vetco.mx',
                'name' => 'Administrador Clínica VETCO',
                'password' => 'Vetco2026!',
                'phone' => '6183678301',
                'user_type' => 'staff',
                'professional_license' => null,
                'specialty' => 'Administración y Finanzas',
                'role' => RoleCatalog::CLINIC_ADMIN,
            ],
            [
                'email' => 'laura.gomez@vetco.mx',
                'name' => 'Dra. Laura Sofía Gómez',
                'password' => 'Vetco2026!',
                'phone' => '6183678304',
                'user_type' => 'staff',
                'professional_license' => 'CED-8424819',
                'specialty' => 'Medicina Interna de Pequeñas Especies',
                'role' => RoleCatalog::VETERINARIAN,
            ],
            [
                'email' => 'auxiliar@vetco.mx',
                'name' => 'Auxiliar Clínico VETCO',
                'password' => 'Vetco2026!',
                'phone' => '6183678306',
                'user_type' => 'staff',
                'professional_license' => null,
                'specialty' => 'Enfermería y Hospitalización',
                'role' => RoleCatalog::VET_ASSISTANT,
            ],
            [
                'email' => 'recepcion@vetco.mx',
                'name' => 'Recepción VETCO',
                'password' => 'Vetco2026!',
                'phone' => '6183678305',
                'user_type' => 'staff',
                'professional_license' => null,
                'specialty' => 'Atención al Cliente y Caja',
                'role' => RoleCatalog::RECEPTIONIST,
            ],
            [
                'email' => 'farmacia@vetco.mx',
                'name' => 'Farmacia e Inventario VETCO',
                'password' => 'Vetco2026!',
                'phone' => '6183678307',
                'user_type' => 'staff',
                'professional_license' => null,
                'specialty' => 'Farmacia, Compras y Lotes FEFO',
                'role' => RoleCatalog::INVENTORY_MANAGER,
            ],
            [
                'email' => 'estetica@vetco.mx',
                'name' => 'Estética Canina VETCO',
                'password' => 'Vetco2026!',
                'phone' => '6183678308',
                'user_type' => 'staff',
                'professional_license' => null,
                'specialty' => 'Estética y Peluquería Veterinaria',
                'role' => RoleCatalog::GROOMER,
            ],
            [
                'email' => 'propietario@vetco.mx',
                'name' => 'Carolina Méndez Rojas',
                'password' => 'Vetco2026!',
                'phone' => '6183678303',
                'user_type' => 'owner',
                'professional_license' => null,
                'specialty' => null,
                'role' => RoleCatalog::OWNER,
            ],
        ];

        foreach ($staffAccounts as $account) {
            /** @var User $user */
            $user = User::query()->firstOrCreate(
                ['email' => $account['email']],
                [
                    'uuid' => (string) Str::uuid(),
                    'default_clinic_id' => $clinic->id,
                    'default_branch_id' => $branch->id,
                    'name' => $account['name'],
                    'password' => Hash::make($account['password']),
                    'phone' => $account['phone'],
                    'user_type' => $account['user_type'],
                    'professional_license' => $account['professional_license'],
                    'specialty' => $account['specialty'],
                    'ui_theme' => 'dark',
                    'preferred_agenda_view' => 'day',
                    'is_active' => true,
                ]
            );
            if ($user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            DB::table('clinic_user')->updateOrInsert(
                ['clinic_id' => $clinic->id, 'user_id' => $user->id],
                [
                    'branch_id' => $branch->id,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            setPermissionsTeamId($clinic->id);
            $user->syncRoles([$account['role']]);

            if ($account['user_type'] === 'owner') {
                DB::table('owners')->updateOrInsert(
                    ['clinic_id' => $clinic->id, 'user_id' => $user->id],
                    [
                        'uuid' => (string) Str::uuid(),
                        'full_name' => $account['name'],
                        'document_id' => 'MERJ890514',
                        'phone' => $account['phone'],
                        'email' => $account['email'],
                        'address' => 'Calle Negrete #318, Col. Centro, Durango',
                        'portal_enabled' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
}
