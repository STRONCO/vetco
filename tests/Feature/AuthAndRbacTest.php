<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AuthRbac\Models\AuditLog;
use App\Modules\AuthRbac\Models\Branch;
use App\Modules\AuthRbac\Models\Clinic;
use App\Modules\AuthRbac\Support\RoleCatalog;
use Database\Seeders\InitialClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialClinicSeeder::class);
    }

    public function test_staff_can_login_access_dashboard_and_audit_is_logged(): void
    {
        $response = $this->post(route('login.attempt'), [
            'email' => 'admin@vetco.mx',
            'password' => 'Vetco2026!',
        ]);

        $response->assertRedirect(route('app.dashboard'));

        $this->get(route('app.dashboard'))
            ->assertOk()
            ->assertSee('Panel de Control')
            ->assertSee('VETCO');

        $this->assertTrue(
            AuditLog::query()->where('event', 'login')->exists()
        );
    }

    public function test_owner_portal_isolation_prevents_access_to_clinic_app(): void
    {
        $this->post(route('portal.login.attempt'), [
            'email' => 'propietario@vetco.mx',
            'password' => 'Vetco2026!',
        ])->assertRedirect(route('portal.dashboard'));

        $this->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Portal de Propietarios');

        $this->get(route('app.dashboard'))
            ->assertRedirect(route('portal.dashboard'));
    }

    public function test_veterinarian_cannot_access_user_or_role_management(): void
    {
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();

        $this->actingAs($vet)
            ->get(route('app.dashboard'))
            ->assertOk();

        $this->actingAs($vet)
            ->get(route('app.users.index'))
            ->assertForbidden();

        $this->actingAs($vet)
            ->get(route('app.roles.index'))
            ->assertForbidden();
    }

    public function test_super_admin_can_create_staff_user_and_assign_role(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $branch = Branch::query()->withoutGlobalScopes()->firstOrFail();

        $response = $this->actingAs($admin)->post(route('app.users.store'), [
            'name' => 'Dr. Julián Herrera',
            'email' => 'julian.herrera@vetco.mx',
            'phone' => '6189990011',
            'role' => RoleCatalog::VETERINARIAN,
            'branch_id' => $branch->id,
            'professional_license' => 'CED-9131094',
            'specialty' => 'Cirugía',
            'password' => 'VetcoSecure1!',
            'password_confirmation' => 'VetcoSecure1!',
            'is_active' => true,
        ]);

        $response->assertRedirect(route('app.users.index'));

        $created = User::query()->where('email', 'julian.herrera@vetco.mx')->first();
        $this->assertNotNull($created);

        $clinic = Clinic::query()->firstOrFail();
        setPermissionsTeamId($clinic->id);
        $this->assertTrue($created->hasRole(RoleCatalog::VETERINARIAN));
        $this->assertTrue($created->can('clinical.records.share_portal'));
    }

    public function test_super_admin_can_update_role_permissions(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $clinic = Clinic::query()->firstOrFail();
        $groomerRole = Role::query()
            ->where('clinic_id', $clinic->id)
            ->where('name', RoleCatalog::GROOMER)
            ->firstOrFail();

        $this->actingAs($admin)
            ->put(route('app.roles.update', $groomerRole), [
                'permissions' => ['grooming.orders.view', 'grooming.orders.manage', 'patients.patients.view'],
            ])
            ->assertRedirect(route('app.roles.index'));

        $this->assertEqualsCanonicalizing(
            ['grooming.orders.view', 'grooming.orders.manage', 'patients.patients.view'],
            $groomerRole->fresh('permissions')->permissions->pluck('name')->all()
        );
    }

    public function test_all_eight_roles_and_generic_users_enforce_strict_domain_boundaries(): void
    {
        $genericEmails = [
            'admin@vetco.mx' => RoleCatalog::SUPER_ADMIN,
            'administracion@vetco.mx' => RoleCatalog::CLINIC_ADMIN,
            'laura.gomez@vetco.mx' => RoleCatalog::VETERINARIAN,
            'auxiliar@vetco.mx' => RoleCatalog::VET_ASSISTANT,
            'recepcion@vetco.mx' => RoleCatalog::RECEPTIONIST,
            'farmacia@vetco.mx' => RoleCatalog::INVENTORY_MANAGER,
            'estetica@vetco.mx' => RoleCatalog::GROOMER,
            'propietario@vetco.mx' => RoleCatalog::OWNER,
        ];

        $clinic = Clinic::query()->firstOrFail();
        setPermissionsTeamId($clinic->id);

        foreach ($genericEmails as $email => $expectedRole) {
            $user = User::query()->where('email', $email)->first();
            $this->assertNotNull($user, "Falta usuario genérico {$email}");
            $this->assertTrue($user->hasRole($expectedRole), "{$email} debe tener rol {$expectedRole}");
        }

        // 1. Administrador de Clínica: accede a gestión de clínica, roles, farmacia y reportes, sin core.branches.manage
        $clinicAdmin = User::query()->where('email', 'administracion@vetco.mx')->firstOrFail();
        $this->actingAs($clinicAdmin)->get(route('app.dashboard'))->assertOk();
        $this->actingAs($clinicAdmin)->get(route('app.roles.index'))->assertOk();
        $this->actingAs($clinicAdmin)->get(route('app.hospitalization.index'))->assertOk();
        $this->assertTrue($clinicAdmin->can('hospitalization.kennels.manage'));
        $this->assertFalse($clinicAdmin->can('core.branches.manage'));

        // 2. Auxiliar Veterinario: ve hospitalización e historias, pero NO puede crear historias ni operar caja ni usuarios
        $assistant = User::query()->where('email', 'auxiliar@vetco.mx')->firstOrFail();
        $this->actingAs($assistant)->get(route('app.dashboard'))->assertOk();
        $this->actingAs($assistant)->get(route('app.hospitalization.index'))->assertOk();
        $this->actingAs($assistant)->get(route('app.clinical.index'))->assertOk();
        $this->actingAs($assistant)->get(route('app.clinical.create'))->assertForbidden();
        $this->actingAs($assistant)->get(route('app.billing.cash.index'))->assertForbidden();
        $this->actingAs($assistant)->get(route('app.users.index'))->assertForbidden();

        // 3. Recepcionista: opera agenda, POS, caja y estética, pero NO historias ni hospitalización ni reportes de cortes
        $reception = User::query()->where('email', 'recepcion@vetco.mx')->firstOrFail();
        $this->actingAs($reception)->get(route('app.dashboard'))->assertOk();
        $this->actingAs($reception)->get(route('app.appointments.index'))->assertOk();
        $this->actingAs($reception)->get(route('app.billing.pos.index'))->assertOk();
        $this->actingAs($reception)->get(route('app.grooming.index'))->assertOk();
        $this->actingAs($reception)->get(route('app.clinical.index'))->assertForbidden();
        $this->actingAs($reception)->get(route('app.hospitalization.index'))->assertForbidden();

        // 4. Encargado de Farmacia: accede a inventario, compras y kardex; bloqueado de historias, agenda, POS y hospitalización
        $pharmacist = User::query()->where('email', 'farmacia@vetco.mx')->firstOrFail();
        $this->actingAs($pharmacist)->get(route('app.dashboard'))->assertOk();
        $this->actingAs($pharmacist)->get(route('app.inventory.index'))->assertOk();
        $this->actingAs($pharmacist)->get(route('app.inventory.purchases'))->assertOk();
        $this->actingAs($pharmacist)->get(route('app.inventory.kardex'))->assertOk();
        $this->actingAs($pharmacist)->get(route('app.clinical.index'))->assertForbidden();
        $this->actingAs($pharmacist)->get(route('app.appointments.index'))->assertForbidden();
        $this->actingAs($pharmacist)->get(route('app.billing.pos.index'))->assertForbidden();
        $this->actingAs($pharmacist)->get(route('app.hospitalization.index'))->assertForbidden();

        // 5. Estilista / Groomer: accede a estética y pacientes; bloqueado de propietarios, agenda médica, historias, caja e inventario
        $groomer = User::query()->where('email', 'estetica@vetco.mx')->firstOrFail();
        $this->actingAs($groomer)->get(route('app.dashboard'))->assertOk();
        $this->actingAs($groomer)->get(route('app.grooming.index'))->assertOk();
        $this->actingAs($groomer)->get(route('app.patients.index'))->assertOk();
        $this->actingAs($groomer)->get(route('app.owners.index'))->assertForbidden();
        $this->actingAs($groomer)->get(route('app.appointments.index'))->assertForbidden();
        $this->actingAs($groomer)->get(route('app.clinical.index'))->assertForbidden();
        $this->actingAs($groomer)->get(route('app.billing.pos.index'))->assertForbidden();
        $this->actingAs($groomer)->get(route('app.inventory.index'))->assertForbidden();
    }
}
