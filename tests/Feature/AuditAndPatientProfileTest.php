<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Database\Seeders\InitialClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditAndPatientProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialClinicSeeder::class);
    }

    public function test_prevents_duplicate_patient_and_duplicate_microchip_for_same_clinic(): void
    {
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();
        $owner = Owner::query()->withoutClinicScope()->firstOrFail();

        $this->actingAs($vet)->post(route('app.patients.store'), [
            'owner_id' => $owner->id,
            'name' => 'Coco',
            'species' => 'Canino',
            'sex' => 'Macho',
            'reproductive_status' => 'Entero',
            'microchip_number' => 'CHIP-DUP-001',
        ])->assertRedirect();

        // Duplicado mismo propietario + nombre + especie (case-insensitive)
        $this->actingAs($vet)->post(route('app.patients.store'), [
            'owner_id' => $owner->id,
            'name' => '  coco ',
            'species' => 'canino',
            'sex' => 'Macho',
            'reproductive_status' => 'Entero',
        ])->assertSessionHasErrors('name');

        // Duplicado microchip en otro paciente
        $this->actingAs($vet)->post(route('app.patients.store'), [
            'owner_id' => $owner->id,
            'name' => 'Otro Perro',
            'species' => 'Canino',
            'sex' => 'Hembra',
            'reproductive_status' => 'Esterilizado',
            'microchip_number' => 'CHIP-DUP-001',
        ])->assertSessionHasErrors('microchip_number');

        $this->assertSame(1, Patient::query()->withoutClinicScope()->where('name', 'Coco')->count());
    }

    public function test_patient_extended_fields_avatar_upload_and_visual_mode_switch_in_staff_and_portal(): void
    {
        Storage::fake('private');

        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $ownerUser = User::query()->where('email', 'propietario@vetco.mx')->firstOrFail();
        $owner = Owner::query()->withoutClinicScope()->where('user_id', $ownerUser->id)->firstOrFail();

        $avatar = UploadedFile::fake()->image('luna.jpg', 400, 400);

        $this->actingAs($admin)->post(route('app.patients.store'), [
            'owner_id' => $owner->id,
            'name' => 'Luna',
            'species' => 'Felino',
            'breed' => 'Siamés',
            'sex' => 'Hembra',
            'birth_date' => '2022-05-01',
            'is_birth_date_estimated' => '1',
            'current_weight_kg' => 4.2,
            'microchip_number' => 'chip-luna-99',
            'blood_type' => 'Tipo A',
            'reproductive_status' => 'Esterilizado',
            'avatar' => $avatar,
            'card_visual_mode' => 'photo',
        ])->assertRedirect();

        $patient = Patient::query()->withoutClinicScope()->where('name', 'Luna')->firstOrFail();

        $this->assertSame('CHIP-LUNA-99', $patient->microchip_number);
        $this->assertSame('Tipo A', $patient->blood_type);
        $this->assertTrue($patient->is_birth_date_estimated);
        $this->assertStringStartsWith('~', $patient->ageLabel());
        $this->assertNotNull($patient->avatar_path);
        $this->assertSame('photo', $patient->resolvedCardVisualMode());
        Storage::disk('private')->assertExists($patient->avatar_path);

        // Staff y el propietario dueño pueden ver el avatar privado
        $this->actingAs($admin)->get(route('media.patients.avatar', ['patient' => $patient->uuid]))->assertOk();
        $this->actingAs($ownerUser)->get(route('media.patients.avatar', ['patient' => $patient->uuid]))->assertOk();

        // Propietario puede cambiar a ilustración del sistema desde el portal sin afectar la vista de la clínica
        $this->actingAs($ownerUser)
            ->patch(route('portal.patients.visual-mode', $patient), ['card_visual_mode' => 'system'])
            ->assertRedirect();
        $this->assertSame('system', $patient->fresh()->resolvedPortalVisualMode());
        $this->assertSame('photo', $patient->fresh()->resolvedCardVisualMode());

        $this->actingAs($ownerUser)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Ver foto');

        // Staff puede marcar fallecido + fecha, reemplazar foto (elimina la anterior físicamente) y editar peso -> genera diff en auditoría
        $firstAvatarPath = $patient->avatar_path;
        $secondAvatar = UploadedFile::fake()->image('luna-nueva.jpg', 320, 320);

        $this->actingAs($admin)->put(route('app.patients.update', $patient), [
            'owner_id' => $owner->id,
            'name' => 'Luna',
            'species' => 'Felino',
            'breed' => 'Siamés',
            'sex' => 'Hembra',
            'birth_date' => '2022-05-01',
            'is_birth_date_estimated' => '1',
            'current_weight_kg' => 4.5,
            'microchip_number' => 'CHIP-LUNA-99',
            'blood_type' => 'Tipo A',
            'reproductive_status' => 'Esterilizado',
            'avatar' => $secondAvatar,
            'card_visual_mode' => 'photo',
            'is_deceased' => '1',
            'deceased_at' => today()->toDateString(),
        ])->assertRedirect(route('app.patients.show', $patient));

        $patient->refresh();
        $this->assertTrue($patient->is_deceased);
        $this->assertSame(today()->toDateString(), $patient->deceased_at?->toDateString());
        $this->assertNotSame($firstAvatarPath, $patient->avatar_path);
        Storage::disk('private')->assertMissing($firstAvatarPath);
        Storage::disk('private')->assertExists($patient->avatar_path);

        // La vista show muestra los datos clínicos nuevos
        $this->actingAs($admin)
            ->get(route('app.patients.show', $patient))
            ->assertOk()
            ->assertSee('CHIP-LUNA-99')
            ->assertSee('Tipo A')
            ->assertSee('Fallecido');

        // La Bitácora de Auditoría traduce eventos al español y muestra cambios Antes -> Después
        $this->actingAs($admin)
            ->get(route('app.audit.index', ['category' => 'patients']))
            ->assertOk()
            ->assertSee('Paciente registrado')
            ->assertSee('Paciente actualizado')
            ->assertSee('Paciente #'.$patient->id)
            ->assertSee('Fallecido');
    }

    public function test_audit_logs_only_real_changes_and_filters_unchanged_values(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();

        $this->actingAs($admin)->post(route('app.owners.store'), [
            'full_name' => 'Daniel Rojas Tapia',
            'phone' => '6181310551',
            'portal_enabled' => '0',
        ])->assertRedirect();

        $owner = Owner::query()->withoutClinicScope()->where('full_name', 'Daniel Rojas Tapia')->firstOrFail();

        // Editar nombre, teléfono y dirección dejando portal_enabled en No (sin cambio)
        $this->actingAs($admin)->put(route('app.owners.update', $owner), [
            'full_name' => 'Damaris Ramos Cortez',
            'phone' => '6181831313',
            'address' => 'Av. Universidad 120',
            'portal_enabled' => '0',
        ])->assertRedirect();

        $log = \App\Modules\AuthRbac\Models\AuditLog::query()
            ->where('event', 'owner.updated')
            ->where('auditable_id', $owner->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertArrayHasKey('full_name', $log->new_values);
        $this->assertArrayHasKey('phone', $log->new_values);
        $this->assertArrayHasKey('address', $log->new_values);
        $this->assertArrayNotHasKey('portal_enabled', $log->new_values);

        // Incluso en registros históricos con valores repetidos (No -> No), AuditLogPresenter los filtra
        $legacyLog = new \App\Modules\AuthRbac\Models\AuditLog([
            'event' => 'owner.updated',
            'auditable_type' => Owner::class,
            'auditable_id' => $owner->id,
            'old_values' => ['full_name' => 'A', 'portal_enabled' => false, 'sale_price' => 100],
            'new_values' => ['full_name' => 'B', 'portal_enabled' => false, 'sale_price' => 150.5],
        ]);

        $presented = \App\Modules\AuthRbac\Support\AuditLogPresenter::present($legacyLog);
        $fields = array_column($presented['changes'], 'field');

        $this->assertContains('Nombre completo', $fields);
        $this->assertContains('Precio venta', $fields);
        $this->assertNotContains('Portal habilitado', $fields);

        $priceRow = collect($presented['changes'])->firstWhere('field', 'Precio venta');
        $this->assertSame('$100.00', $priceRow['old']);
        $this->assertSame('$150.50', $priceRow['new']);
    }
}
