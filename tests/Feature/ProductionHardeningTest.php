<?php

namespace Tests\Feature;

use App\Models\User;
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
}
