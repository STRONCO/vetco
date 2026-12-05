<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AuthRbac\Models\AuditLog;
use App\Modules\Inventory\Models\ProductCategory;
use App\Modules\Patients\Models\Owner;
use Database\Seeders\InitialClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialClinicSeeder::class);
    }

    public function test_duplicate_inventory_category_returns_validation_error_instead_of_500(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('app.inventory.categories.store'), ['name' => 'Antiparasitarios'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('app.inventory.categories.store'), ['name' => 'Antiparasitarios'])
            ->assertSessionHasErrors('name');

        // Soft-delete y recrear restaura limpiamente sin colisión de índice único
        ProductCategory::query()->where('slug', 'antiparasitarios')->firstOrFail()->delete();

        $this->actingAs($admin)
            ->post(route('app.inventory.categories.store'), ['name' => 'Antiparasitarios'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('product_categories', [
            'slug' => 'antiparasitarios',
            'deleted_at' => null,
        ]);
    }

    public function test_editing_owner_portal_email_to_existing_user_returns_validation_error(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $owner = Owner::query()->whereNotNull('user_id')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('app.owners.update', $owner), [
                'full_name' => $owner->full_name,
                'phone' => $owner->phone ?: '6181234567',
                'email' => 'laura.gomez@vetco.mx',
                'portal_enabled' => 1,
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_pos_quick_owner_enforces_mysql_phone_column_length(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();

        $this->actingAs($admin)
            ->postJson(route('app.billing.pos.owners.store'), [
                'full_name' => 'Cliente Teléfono Largo',
                'phone' => str_repeat('9', 35),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('phone');
    }

    public function test_small_exotic_patient_weight_is_accepted(): void
    {
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();
        $owner = Owner::query()->firstOrFail();

        $this->actingAs($vet)
            ->post(route('app.patients.store'), [
                'owner_id' => $owner->id,
                'name' => 'Pipi',
                'species' => 'Gecko',
                'breed' => 'Gecko Leopardo',
                'sex' => 'Macho',
                'current_weight_kg' => '0.02',
                'reproductive_status' => 'Entero',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('patients', ['name' => 'Pipi', 'species' => 'Gecko']);
    }

    public function test_audit_log_export_prune_preview_and_safe_pruning_work_correctly(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $clinicId = (int) $admin->default_clinic_id;

        // Crear 2 registros antiguos (120 días) y 1 reciente (2 días)
        AuditLog::query()->create([
            'clinic_id' => $clinicId,
            'user_id' => $admin->id,
            'event' => 'login.success',
            'auditable_type' => User::class,
            'auditable_id' => $admin->id,
            'ip_address' => '192.168.1.50',
            'created_at' => now()->subDays(120),
        ]);
        AuditLog::query()->create([
            'clinic_id' => $clinicId,
            'user_id' => $admin->id,
            'event' => 'patient.updated',
            'auditable_type' => User::class,
            'auditable_id' => $admin->id,
            'ip_address' => '192.168.1.51',
            'created_at' => now()->subDays(100),
        ]);
        $recentLog = AuditLog::query()->create([
            'clinic_id' => $clinicId,
            'user_id' => $admin->id,
            'event' => 'invoice.created',
            'auditable_type' => User::class,
            'auditable_id' => $admin->id,
            'ip_address' => '192.168.1.52',
            'created_at' => now()->subDays(2),
        ]);

        // Vista principal con labels y toggle IP
        $this->actingAs($admin)
            ->get(route('app.audit.index'))
            ->assertOk()
            ->assertSee('Mostrar IP')
            ->assertSee('Exportar CSV')
            ->assertSee('Depurar antiguos');

        // Vista previa de depuración (> 90 días debe detectar exactamente 2 registros)
        $this->actingAs($admin)
            ->getJson(route('app.audit.prune.preview', ['days' => 90]))
            ->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonPath('days', 90);

        // Respaldo CSV del rango a depurar
        $csvResponse = $this->actingAs($admin)
            ->get(route('app.audit.export', ['prune_days' => 90]))
            ->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('content-type'));
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('login.success', $csvContent);
        $this->assertStringNotContainsString('invoice.created', $csvContent);

        // Ejecutar depuración (> 90 días)
        $this->actingAs($admin)
            ->post(route('app.audit.prune'), ['days' => 90])
            ->assertRedirect(route('app.audit.index'));

        // El registro reciente permanece y se registró el evento resumen audit.pruned
        $this->assertDatabaseHas('audit_logs', ['id' => $recentLog->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'audit.pruned', 'clinic_id' => $clinicId]);
        $this->assertSame(
            0,
            AuditLog::query()->where('clinic_id', $clinicId)->where('created_at', '<', now()->subDays(90))->count()
        );
    }
}
