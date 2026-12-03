<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AuthRbac\Models\Clinic;
use App\Modules\AuthRbac\Support\RoleCatalog;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Database\Seeders\InitialClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchableSelectEndpointsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialClinicSeeder::class);
    }

    public function test_owner_search_returns_initial_batch_filters_by_fields_and_isolates_clinic(): void
    {
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();
        $clinicId = (int) $vet->default_clinic_id;

        // Crear 28 propietarios adicionales para validar paginación/límite de 25
        for ($i = 1; $i <= 28; $i++) {
            Owner::query()->withoutClinicScope()->create([
                'clinic_id' => $clinicId,
                'full_name' => sprintf('Propietario Demo %02d', $i),
                'phone' => sprintf('618100%04d', $i),
                'email' => "demo{$i}@vetco.test",
            ]);
        }

        $targetOwner = Owner::query()->withoutClinicScope()->create([
            'clinic_id' => $clinicId,
            'full_name' => 'Valeria Montoya Quiroz',
            'phone' => '6189998877',
            'document_id' => 'INE-VAL-7744',
            'email' => 'valeria.montoya@ejemplo.mx',
        ]);

        // Propietario de otra clínica que jamás debe filtrarse aquí
        $otherClinic = Clinic::query()->create([
            'name' => 'Clínica Externa',
            'country_code' => '52',
            'timezone' => 'America/Mexico_City',
            'currency' => 'MXN',
        ]);

        Owner::query()->withoutClinicScope()->create([
            'clinic_id' => $otherClinic->id,
            'full_name' => 'Valeria Externa Secreta',
            'phone' => '6189990000',
            'email' => 'externa@otra.mx',
        ]);

        // 1. Sin término de búsqueda -> devuelve máximo 25 y total_matching real (>= 30)
        $initial = $this->actingAs($vet)
            ->getJson(route('app.owners.search'))
            ->assertOk()
            ->assertJsonCount(25, 'items')
            ->assertJsonStructure([
                'items' => [['value', 'label', 'sublabel', 'meta']],
                'total_matching',
            ]);

        $this->assertGreaterThanOrEqual(30, $initial->json('total_matching'));

        // 2. Búsqueda case-insensitive por nombre -> solo trae la de esta clínica
        $this->actingAs($vet)
            ->getJson(route('app.owners.search', ['q' => 'valeria']))
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('total_matching', 1)
            ->assertJsonPath('items.0.value', $targetOwner->id)
            ->assertJsonMissing(['label' => 'Valeria Externa Secreta (6189990000)']);

        // 3. Búsqueda por teléfono, documento y correo
        foreach (['6189998877', 'INE-VAL-7744', 'valeria.montoya@ejemplo.mx'] as $query) {
            $this->actingAs($vet)
                ->getJson(route('app.owners.search', ['q' => $query]))
                ->assertOk()
                ->assertJsonCount(1, 'items')
                ->assertJsonPath('items.0.value', $targetOwner->id);
        }
    }

    public function test_patient_search_filters_by_pet_and_owner_returns_metadata_and_isolates_clinic(): void
    {
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();
        $owner = Owner::query()->withoutClinicScope()->firstOrFail();
        $clinicId = (int) $vet->default_clinic_id;

        for ($i = 1; $i <= 26; $i++) {
            Patient::query()->withoutClinicScope()->create([
                'clinic_id' => $clinicId,
                'owner_id' => $owner->id,
                'name' => sprintf('Mascota %02d', $i),
                'species' => 'Canino',
                'sex' => 'Macho',
            ]);
        }

        $uniqueOwner = Owner::query()->withoutClinicScope()->create([
            'clinic_id' => $clinicId,
            'full_name' => 'Esteban Paredes',
            'phone' => '6187771122',
        ]);

        $targetPet = Patient::query()->withoutClinicScope()->create([
            'clinic_id' => $clinicId,
            'owner_id' => $uniqueOwner->id,
            'name' => 'Zafiro',
            'species' => 'Felino',
            'breed' => 'Azul Ruso',
            'sex' => 'Hembra',
            'microchip_number' => 'CHIP-99001122',
            'current_weight_kg' => 4.35,
            'reproductive_status' => 'Esterilizado',
        ]);

        // Paciente en otra clínica (no debe aparecer nunca)
        $otherClinic = Clinic::query()->create([
            'name' => 'Clínica Norte',
            'country_code' => '52',
            'timezone' => 'America/Mexico_City',
            'currency' => 'MXN',
        ]);
        $otherOwner = Owner::query()->withoutClinicScope()->create([
            'clinic_id' => $otherClinic->id,
            'full_name' => 'Esteban Externo',
            'phone' => '6180001111',
        ]);
        Patient::query()->withoutClinicScope()->create([
            'clinic_id' => $otherClinic->id,
            'owner_id' => $otherOwner->id,
            'name' => 'Zafiro Externo',
            'species' => 'Felino',
            'sex' => 'Macho',
        ]);

        // 1. Límite de 25 resultados iniciales + total real
        $initial = $this->actingAs($vet)
            ->getJson(route('app.patients.search'))
            ->assertOk()
            ->assertJsonCount(25, 'items');
        $this->assertGreaterThanOrEqual(27, $initial->json('total_matching'));

        // 2. Búsqueda por nombre, raza, microchip y propietario + metadatos clínicos
        foreach (['zafiro', 'azul ruso', 'CHIP-99001122', 'Esteban Paredes'] as $query) {
            $this->actingAs($vet)
                ->getJson(route('app.patients.search', ['q' => $query]))
                ->assertOk()
                ->assertJsonCount(1, 'items')
                ->assertJsonPath('items.0.value', $targetPet->id)
                ->assertJsonPath('items.0.meta.badge_label', 'Zafiro (Felino)')
                ->assertJsonPath('items.0.meta.weight', '4.35')
                ->assertJsonPath('items.0.meta.repro', 'Esterilizado');
        }
    }

    public function test_search_endpoints_enforce_rbac_and_block_portal_users(): void
    {
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();
        $ownerUser = User::query()->where('email', 'propietario@vetco.mx')->firstOrFail();

        // Crear un usuario Groomer (tiene patients.patients.view pero NO patients.owners.view)
        $groomer = User::query()->create([
            'default_clinic_id' => $vet->default_clinic_id,
            'default_branch_id' => $vet->default_branch_id,
            'name' => 'Estilista Demo',
            'email' => 'groomer.test@vetco.mx',
            'password' => 'Secret123!',
            'user_type' => 'staff',
            'is_active' => true,
        ]);
        $groomer->clinics()->attach($vet->default_clinic_id, [
            'branch_id' => $vet->default_branch_id,
            'is_active' => true,
        ]);
        setPermissionsTeamId($vet->default_clinic_id);
        $groomer->assignRole(RoleCatalog::GROOMER);

        // Groomer puede buscar pacientes, pero NO propietarios
        $this->actingAs($groomer)->getJson(route('app.patients.search'))->assertOk();
        $this->actingAs($groomer)->getJson(route('app.owners.search'))->assertForbidden();

        // Propietario del portal no puede acceder a ningún endpoint staff (redirigido al portal)
        $this->actingAs($ownerUser)->getJson(route('app.owners.search'))->assertRedirect(route('portal.dashboard'));
        $this->actingAs($ownerUser)->getJson(route('app.patients.search'))->assertRedirect(route('portal.dashboard'));
    }

    public function test_all_six_module_views_render_remote_searchable_select_with_preselection(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $owner = Owner::query()->withoutClinicScope()->firstOrFail();
        $patient = Patient::query()->withoutClinicScope()->create([
            'clinic_id' => $owner->clinic_id,
            'owner_id' => $owner->id,
            'name' => 'Apolo',
            'species' => 'Canino',
            'breed' => 'Labrador',
            'sex' => 'Macho',
        ]);

        // 1. Pacientes index (propietario)
        $this->actingAs($admin)
            ->get(route('app.patients.index'))
            ->assertOk()
            ->assertSee('data-searchable-select', false)
            ->assertSee(route('app.owners.search'), false);

        // 2. Paciente show (propietario preseleccionado)
        $this->actingAs($admin)
            ->get(route('app.patients.show', $patient))
            ->assertOk()
            ->assertSee('data-searchable-select', false)
            ->assertSee(route('app.owners.search'), false)
            ->assertSee($owner->full_name);

        // 3. Historia clínica create (paciente preseleccionado)
        $this->actingAs($admin)
            ->get(route('app.clinical.create', ['patient_id' => $patient->id]))
            ->assertOk()
            ->assertSee('data-searchable-select', false)
            ->assertSee(route('app.patients.search'), false)
            ->assertSee('Apolo (Canino · Labrador)');

        // 4. Agenda index (paciente preseleccionado)
        $this->actingAs($admin)
            ->get(route('app.appointments.index', ['patient_id' => $patient->id]))
            ->assertOk()
            ->assertSee('data-searchable-select', false)
            ->assertSee(route('app.patients.search'), false)
            ->assertSee('Apolo (Canino · Labrador)');

        // 5. Hospitalización index (paciente preseleccionado)
        $this->actingAs($admin)
            ->get(route('app.hospitalization.index', ['admit_patient_id' => $patient->id]))
            ->assertOk()
            ->assertSee('data-searchable-select', false)
            ->assertSee(route('app.patients.search'), false)
            ->assertSee('Apolo (Canino · Labrador)');

        // 6. Estética index (paciente)
        $this->actingAs($admin)
            ->get(route('app.grooming.index'))
            ->assertOk()
            ->assertSee('data-searchable-select', false)
            ->assertSee(route('app.patients.search'), false);
    }
}
