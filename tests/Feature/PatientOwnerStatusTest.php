<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Hospitalization\Models\Hospitalization;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Database\Seeders\InitialClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientOwnerStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialClinicSeeder::class);
    }

    public function test_owner_cannot_be_deactivated_with_active_pets_and_reactivating_keeps_pets_inactive(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $ownerUser = User::query()->where('email', 'propietario@vetco.mx')->firstOrFail();
        $owner = Owner::query()->withoutClinicScope()->where('user_id', $ownerUser->id)->firstOrFail();
        $owner->update(['portal_enabled' => true]);

        $petA = Patient::query()->withoutClinicScope()->create([
            'clinic_id' => $owner->clinic_id,
            'owner_id' => $owner->id,
            'name' => 'Kobu',
            'species' => 'Canino',
            'sex' => 'Macho',
        ]);

        $petB = Patient::query()->withoutClinicScope()->create([
            'clinic_id' => $owner->clinic_id,
            'owner_id' => $owner->id,
            'name' => 'Nala',
            'species' => 'Felino',
            'sex' => 'Hembra',
        ]);

        // 1. No se puede desactivar propietario mientras tenga mascotas activas
        $this->actingAs($admin)
            ->patch(route('app.owners.toggle-status', $owner))
            ->assertRedirect()
            ->assertSessionHas('toast.type', 'error');

        $this->assertTrue($owner->fresh()->is_active);

        // 2. Desactivar ambas mascotas
        $this->actingAs($admin)->patch(route('app.patients.toggle-status', $petA))->assertRedirect();
        $this->actingAs($admin)->patch(route('app.patients.toggle-status', $petB))->assertRedirect();

        $this->assertFalse($petA->fresh()->is_active);
        $this->assertFalse($petB->fresh()->is_active);

        // Mascotas inactivas no aparecen en buscador ni en listado por defecto, pero sí en filtro inactive
        $this->actingAs($admin)
            ->getJson(route('app.patients.search', ['q' => 'Kobu']))
            ->assertOk()
            ->assertJsonCount(0, 'items');

        $this->actingAs($admin)
            ->get(route('app.patients.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Kobu')
            ->assertSee('Nala');

        // 3. Ahora sí se puede desactivar al propietario -> pausa su usuario del portal y sale de buscadores
        $this->actingAs($admin)
            ->patch(route('app.owners.toggle-status', $owner))
            ->assertRedirect()
            ->assertSessionHas('toast.type', 'success');

        $this->assertFalse($owner->fresh()->is_active);
        $this->assertFalse($ownerUser->fresh()->is_active);

        $this->actingAs($admin)
            ->getJson(route('app.owners.search', ['q' => $owner->full_name]))
            ->assertOk()
            ->assertJsonCount(0, 'items');

        $this->actingAs($admin)
            ->getJson(route('app.billing.pos.owners', ['q' => $owner->full_name]))
            ->assertOk()
            ->assertJsonCount(0, 'items');

        // 4. Mientras el propietario siga inactivo, NO se puede reactivar una mascota
        $this->actingAs($admin)
            ->patch(route('app.patients.toggle-status', $petA))
            ->assertRedirect()
            ->assertSessionHas('toast.type', 'error');

        $this->assertFalse($petA->fresh()->is_active);

        // 5. Reactivar propietario -> se reactiva propietario y portal, pero sus mascotas siguen inactivas
        $this->actingAs($admin)
            ->patch(route('app.owners.toggle-status', $owner))
            ->assertRedirect()
            ->assertSessionHas('toast.type', 'success');

        $this->assertTrue($owner->fresh()->is_active);
        $this->assertTrue($ownerUser->fresh()->is_active);
        $this->assertFalse($petA->fresh()->is_active);
        $this->assertFalse($petB->fresh()->is_active);

        // 6. Reactivar manualmente solo a Kobu -> Kobu queda activa y Nala sigue inactiva
        $this->actingAs($admin)
            ->patch(route('app.patients.toggle-status', $petA))
            ->assertRedirect()
            ->assertSessionHas('toast.type', 'success');

        $this->assertTrue($petA->fresh()->is_active);
        $this->assertFalse($petB->fresh()->is_active);

        $this->actingAs($admin)
            ->getJson(route('app.patients.search', ['q' => 'Kobu']))
            ->assertOk()
            ->assertJsonCount(1, 'items');

        $this->actingAs($admin)
            ->getJson(route('app.patients.search', ['q' => 'Nala']))
            ->assertOk()
            ->assertJsonCount(0, 'items');
    }

    public function test_hospitalized_patient_cannot_be_deactivated(): void
    {
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();
        $owner = Owner::query()->withoutClinicScope()->firstOrFail();
        $patient = Patient::query()->withoutClinicScope()->create([
            'clinic_id' => $owner->clinic_id,
            'owner_id' => $owner->id,
            'name' => 'Simba',
            'species' => 'Felino',
            'sex' => 'Macho',
        ]);

        Hospitalization::query()->withoutClinicScope()->create([
            'clinic_id' => $owner->clinic_id,
            'branch_id' => $vet->default_branch_id,
            'admission_number' => 'HOSP-TEST-001',
            'owner_id' => $owner->id,
            'patient_id' => $patient->id,
            'attending_vet_id' => $vet->id,
            'admitted_at' => now(),
            'triage_level' => 'stable',
            'status' => 'admitted',
            'admission_reason' => 'Observación post-operatoria',
        ]);

        $this->actingAs($vet)
            ->patch(route('app.patients.toggle-status', $patient))
            ->assertRedirect()
            ->assertSessionHas('toast.type', 'error');

        $this->assertTrue($patient->fresh()->is_active);
    }
}
