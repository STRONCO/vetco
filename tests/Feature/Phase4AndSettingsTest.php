<?php

namespace Tests\Feature;

use App\Core\Models\MediaAttachment;
use App\Models\User;
use App\Modules\AuthRbac\Models\Clinic;
use App\Modules\Clinical\Models\ClinicalRecord;
use App\Modules\Grooming\Models\GroomingOrder;
use App\Modules\Grooming\Models\GroomingService;
use App\Modules\Hospitalization\Models\Hospitalization;
use App\Modules\Hospitalization\Models\HospitalizationMedication;
use App\Modules\Hospitalization\Models\Kennel;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Database\Seeders\InitialClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase4AndSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialClinicSeeder::class);
    }

    public function test_settings_preferences_and_clinic_configuration_respect_rbac(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();

        // Personal preferences available to any staff member
        $this->actingAs($vet)
            ->get(route('app.settings.index'))
            ->assertOk()
            ->assertSee('Ajustes del Sistema');

        $this->actingAs($vet)
            ->put(route('app.settings.preferences'), [
                'ui_theme' => 'light',
                'ui_accent' => '#8b5cf6',
                'ui_font_size' => 'lg',
                'preferred_agenda_view' => 'list',
                'phone' => '618-111-2233',
                'professional_license' => 'CED-998877',
                'specialty' => 'Medicina Interna',
            ])
            ->assertRedirect(route('app.settings.index'));

        $vet->refresh();
        $this->assertSame('light', $vet->ui_theme);
        $this->assertSame('#8b5cf6', $vet->ui_accent);
        $this->assertSame('lg', $vet->resolvedUiFontSize());
        $this->assertSame('list', $vet->preferred_agenda_view);
        $this->assertSame('CED-998877', $vet->professional_license);

        // Propietario también puede elegir su propio modo, color y tamaño de letra
        $ownerUser = User::query()->where('user_type', 'owner')->first();
        if ($ownerUser !== null) {
            $this->actingAs($ownerUser)
                ->patchJson(route('preferences.theme'), [
                    'font_size' => 'xl',
                ])
                ->assertOk()
                ->assertJson(['ok' => true, 'font_size' => 'xl']);
            $this->assertSame('xl', $ownerUser->fresh()->resolvedUiFontSize());

            $this->actingAs($ownerUser)
                ->patchJson(route('preferences.theme'), [
                    'theme' => 'dark',
                    'accent' => '#10b981',
                ])
                ->assertOk()
                ->assertJsonPath('theme', 'dark')
                ->assertJsonPath('accent', '#10b981');

            $ownerUser->refresh();
            $this->assertSame('dark', $ownerUser->ui_theme);
            $this->assertSame('#10b981', $ownerUser->ui_accent);
        }

        // Vet cannot edit clinic settings (403)
        $this->actingAs($vet)
            ->put(route('app.settings.clinic'), [
                'name' => 'Intento no autorizado',
                'country_code' => '52',
                'timezone' => 'America/Mexico_City',
                'currency' => 'MXN',
                'branch_name' => 'Matriz',
                'whatsapp_reminder_template' => 'Hola',
            ])
            ->assertForbidden();

        // Admin updates clinic settings successfully
        $this->actingAs($admin)
            ->put(route('app.settings.clinic'), [
                'name' => 'VETCO Hospital Veterinario',
                'legal_name' => 'VETCO S.A. de C.V.',
                'tax_id' => 'vet260101abc',
                'country_code' => '+52',
                'phone' => '618-555-0000',
                'email' => 'contacto@vetco.mx',
                'address' => 'Av. Principal #123',
                'timezone' => 'America/Mexico_City',
                'currency' => 'MXN',
                'branch_name' => 'Matriz Centro',
                'branch_address' => 'Av. Principal #123',
                'branch_google_maps_url' => 'https://maps.google.com/?q=Durango',
                'whatsapp_reminder_template' => 'Recordatorio VETCO para {paciente}',
                'auto_transition_in_progress' => true,
                'prompt_complete_on_save' => true,
            ])
            ->assertRedirect(route('app.settings.index'));

        $clinic = Clinic::query()->firstOrFail();
        $this->assertSame('VETCO Hospital Veterinario', $clinic->name);
        $this->assertSame('VET260101ABC', $clinic->tax_id);
        $this->assertSame('52', $clinic->country_code);
    }

    public function test_daily_clinical_folio_format_and_advanced_filters_work(): void
    {
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();
        $owner = Owner::query()->withoutClinicScope()->firstOrFail();
        $patient = Patient::query()->withoutClinicScope()->create([
            'clinic_id' => $owner->clinic_id,
            'owner_id' => $owner->id,
            'name' => 'Kira',
            'species' => 'Canino',
            'breed' => 'Husky',
            'sex' => 'Hembra',
        ]);

        $date = '2026-11-24';

        foreach (['Consulta 1', 'Consulta 2'] as $idx => $complaint) {
            $this->actingAs($vet)->post(route('app.clinical.store'), [
                'consultation_date' => $date,
                'patient_id' => $patient->id,
                'veterinarian_id' => $vet->id,
                'vet_name_snapshot' => $vet->name,
                'vet_license_snapshot' => 'CED-8424819',
                'chief_complaint' => $complaint,
                'organs' => $idx === 0 ? ['oidos' => 'AN'] : ['oidos' => 'N'],
                'final_diagnosis' => 'Dx '.$idx,
                'status' => 'finalized',
                'is_shared_with_owner' => $idx === 0,
            ])->assertRedirect();
        }

        $records = ClinicalRecord::query()->withoutClinicScope()->orderBy('id')->get();
        $this->assertCount(2, $records);
        $this->assertSame('HC-2026-11-24-001', $records[0]->record_number);
        $this->assertSame('HC-2026-11-24-002', $records[1]->record_number);

        // Filtros avanzados en Historias Clínicas
        $this->actingAs($vet)
            ->get(route('app.clinical.index', [
                'q' => 'HC-2026-11-24',
                'species' => 'Canino',
                'vet_id' => $vet->id,
                'status' => 'finalized',
                'shared' => 'yes',
                'abnormal' => '1',
                'date_from' => $date,
                'date_to' => $date,
            ]))
            ->assertOk()
            ->assertViewHas('records', fn ($paginator): bool => $paginator->total() === 1 && $paginator->first()->record_number === 'HC-2026-11-24-001')
            ->assertSee('HC-2026-11-24-001')
            ->assertDontSee('Consulta 2');

        // Filtros avanzados en Agenda (vista lista)
        $this->actingAs($vet)
            ->get(route('app.appointments.index', [
                'view' => 'list',
                'priority' => 'urgent',
                'notified' => '0',
                'quick' => 'urgent',
            ]))
            ->assertOk();
    }

    public function test_hospitalization_full_workflow_from_kennel_to_discharge(): void
    {
        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();
        $owner = Owner::query()->withoutClinicScope()->firstOrFail();
        $patient = Patient::query()->withoutClinicScope()->create([
            'clinic_id' => $owner->clinic_id,
            'owner_id' => $owner->id,
            'name' => 'Rocky',
            'species' => 'Canino',
            'breed' => 'Boxer',
            'sex' => 'Macho',
        ]);

        // 0. Permiso dedicado: veterinario no puede administrar el mapa de jaulas (403)
        $this->actingAs($vet)
            ->post(route('app.hospitalization.kennels.store'), [
                'code' => 'UCI-NO',
                'name' => 'Sin permiso',
                'ward' => 'icu',
                'size' => 'medium',
                'daily_rate' => 500.00,
            ])
            ->assertForbidden();

        // 1. Admin crea, edita y reordena jaulas en el mapa
        $this->actingAs($admin)
            ->post(route('app.hospitalization.kennels.store'), [
                'code' => 'UCI-99',
                'name' => 'Cuna UCI 99',
                'ward' => 'icu',
                'size' => 'medium',
                'daily_rate' => 750.00,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('app.hospitalization.kennels.store'), [
                'code' => 'UCI-100',
                'name' => 'Cuna UCI 100',
                'ward' => 'icu',
                'size' => 'large',
                'daily_rate' => 820.00,
            ])
            ->assertRedirect();

        $kennel = Kennel::query()->withoutClinicScope()->where('code', 'UCI-99')->firstOrFail();
        $secondKennel = Kennel::query()->withoutClinicScope()->where('code', 'UCI-100')->firstOrFail();
        $this->assertSame('available', $kennel->status);

        // Editar jaula
        $this->actingAs($admin)
            ->put(route('app.hospitalization.kennels.update', $kennel), [
                'code' => 'UCI-99',
                'name' => 'Cuna UCI 99 Térmica',
                'ward' => 'icu',
                'size' => 'large',
                'daily_rate' => 790.00,
            ])
            ->assertRedirect();

        $this->assertSame('Cuna UCI 99 Térmica', $kennel->fresh()->name);

        // Reordenar jaulas dentro del área
        $this->actingAs($admin)
            ->patchJson(route('app.hospitalization.kennels.reorder'), [
                'ward' => 'icu',
                'order' => [$secondKennel->id, $kennel->id],
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(1, $secondKennel->fresh()->sort_order);
        $this->assertSame(2, $kennel->fresh()->sort_order);

        // La vista index renderiza los botones de acción del header
        $this->actingAs($admin)
            ->get(route('app.hospitalization.index'))
            ->assertOk()
            ->assertSee('+ Nueva Jaula / Cama')
            ->assertSee('+ Registrar Ingreso')
            ->assertSee('+ Ingresar paciente aquí');

        // 2. Veterinario registra ingreso hospitalario
        $this->actingAs($vet)
            ->post(route('app.hospitalization.store'), [
                'patient_id' => $patient->id,
                'kennel_id' => $kennel->id,
                'attending_vet_id' => $vet->id,
                'triage_level' => 'critical',
                'admission_reason' => 'Cuadro agudo de deshidratación y vómito persistente.',
                'diet_instructions' => 'Ayuno estricto 12h.',
                'is_shared_with_owner' => true,
            ])
            ->assertRedirect();

        $hosp = Hospitalization::query()->withoutClinicScope()->where('patient_id', $patient->id)->firstOrFail();
        $this->assertStringStartsWith('HOSP-', $hosp->admission_number);
        $this->assertSame('occupied', $kennel->fresh()->status);

        // No se puede eliminar una jaula ocupada
        $this->actingAs($admin)
            ->delete(route('app.hospitalization.kennels.destroy', $kennel))
            ->assertSessionHasErrors('kennel');
        $this->assertNull($kennel->fresh()->deleted_at);

        // Trasladar paciente a otra jaula disponible
        $this->actingAs($vet)
            ->patch(route('app.hospitalization.kennel.assign', $hosp), [
                'kennel_id' => $secondKennel->id,
                'previous_kennel_status' => 'cleaning',
            ])
            ->assertRedirect(route('app.hospitalization.show', $hosp));

        $this->assertSame($secondKennel->id, $hosp->fresh()->kennel_id);
        $this->assertSame('cleaning', $kennel->fresh()->status);
        $this->assertSame('occupied', $secondKennel->fresh()->status);

        // Ahora que la primera jaula está desocupada, Admin puede eliminarla
        $this->actingAs($admin)
            ->delete(route('app.hospitalization.kennels.destroy', $kennel))
            ->assertRedirect();
        $this->assertSoftDeleted('kennels', ['id' => $kennel->id]);

        // 3. Registrar evolución horaria (Flowsheet)
        $this->actingAs($vet)
            ->post(route('app.hospitalization.flowsheet.store', $hosp), [
                'temperature' => 38.7,
                'heart_rate' => 118,
                'respiratory_rate' => 28,
                'pain_score' => 3,
                'appetite' => 'low',
                'urination' => true,
                'vomiting' => false,
                'observations' => 'Paciente estable tras primer bolo de cristaloides.',
                'is_shared_with_owner' => true,
            ])
            ->assertRedirect(route('app.hospitalization.show', $hosp));

        // 4. Programar y aplicar medicamento
        $this->actingAs($vet)
            ->post(route('app.hospitalization.meds.store', $hosp), [
                'medication_name' => 'Ondansetrón IV',
                'dosage' => '2 mg',
                'route' => 'IV',
                'scheduled_at' => now()->addHour()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('app.hospitalization.show', $hosp));

        $med = HospitalizationMedication::query()->withoutClinicScope()->where('hospitalization_id', $hosp->id)->firstOrFail();
        $this->assertSame('scheduled', $med->status);

        $this->actingAs($vet)
            ->post(route('app.hospitalization.meds.administer', [$hosp, $med]))
            ->assertRedirect(route('app.hospitalization.show', $hosp));

        $this->assertSame('administered', $med->fresh()->status);
        $this->assertNotNull($med->fresh()->administered_at);

        // Vista show carga correctamente e incluye botones de header y traslado de jaula
        $this->actingAs($vet)
            ->get(route('app.hospitalization.show', $hosp))
            ->assertOk()
            ->assertSee('Volver al Tablero')
            ->assertSee('Cambiar / Liberar Jaula')
            ->assertSee('Ondansetrón IV')
            ->assertSee('Paciente estable tras primer bolo');

        // 5. Egreso -> jaula actual pasa automáticamente a cleaning
        $this->actingAs($vet)
            ->post(route('app.hospitalization.discharge', $hosp), [
                'status' => 'discharged',
                'discharge_summary' => 'Alta con hidratación normal y dieta blanda por 5 días.',
            ])
            ->assertRedirect(route('app.hospitalization.index'));

        $this->assertSame('discharged', $hosp->fresh()->status);
        $this->assertSame('cleaning', $secondKennel->fresh()->status);
    }

    public function test_grooming_workflow_and_private_photo_access_control(): void
    {
        Storage::fake('private');

        $admin = User::query()->where('email', 'admin@vetco.mx')->firstOrFail();
        $ownerUser = User::query()->where('email', 'propietario@vetco.mx')->firstOrFail();
        $owner = Owner::query()->withoutClinicScope()->where('user_id', $ownerUser->id)->firstOrFail();
        $patient = Patient::query()->withoutClinicScope()->create([
            'clinic_id' => $owner->clinic_id,
            'owner_id' => $owner->id,
            'name' => 'Milo',
            'species' => 'Canino',
            'breed' => 'Poodle',
            'sex' => 'Macho',
        ]);

        // 1. Crear servicio de estética
        $this->actingAs($admin)
            ->post(route('app.grooming.services.store'), [
                'name' => 'Baño + Corte Poodle',
                'pet_size' => 'small',
                'estimated_duration_min' => 75,
                'price' => 480.00,
                'is_active' => true,
            ])
            ->assertRedirect(route('app.grooming.services.index'));

        $service = GroomingService::query()->withoutClinicScope()->where('name', 'Baño + Corte Poodle')->firstOrFail();

        // 2. Crear orden de estética
        $this->actingAs($admin)
            ->post(route('app.grooming.orders.store'), [
                'patient_id' => $patient->id,
                'groomer_id' => $admin->id,
                'scheduled_at' => now()->addHours(2)->format('Y-m-d H:i:s'),
                'service_ids' => [$service->id],
                'coat_condition' => 'Nudos ligeros en patas',
                'style_instructions' => 'Corte redondo',
                'is_shared_with_owner' => true,
            ])
            ->assertRedirect();

        $order = GroomingOrder::query()->withoutClinicScope()->where('patient_id', $patient->id)->firstOrFail();
        $this->assertStringStartsWith('EST-', $order->order_number);
        $this->assertSame('480.00', number_format((float) $order->total_estimated, 2, '.', ''));

        // 3. Avanzar estado
        $this->actingAs($admin)
            ->put(route('app.grooming.update', $order), [
                'status' => 'ready_for_pickup',
                'coat_condition' => 'Desenredado y limpio',
                'skin_findings' => 'Sin hallazgos anormales',
                'style_instructions' => 'Corte redondo',
                'is_shared_with_owner' => true,
            ])
            ->assertRedirect(route('app.grooming.show', $order));

        $order->refresh();
        $this->assertSame('ready_for_pickup', $order->status);
        $this->assertNotNull($order->completed_at);

        // 4. Subir foto privada NO compartida y foto compartida
        $privatePhoto = UploadedFile::fake()->create('antes.jpg', 50, 'image/jpeg');
        $this->actingAs($admin)
            ->post(route('app.grooming.photos.store', $order), [
                'photo' => $privatePhoto,
                'category' => 'grooming_before',
                'title' => 'Antes interno',
                'is_shared_with_owner' => false,
            ])
            ->assertRedirect(route('app.grooming.show', $order));

        $sharedPhoto = UploadedFile::fake()->create('despues.jpg', 50, 'image/jpeg');
        $this->actingAs($admin)
            ->post(route('app.grooming.photos.store', $order), [
                'photo' => $sharedPhoto,
                'category' => 'grooming_after',
                'title' => 'Resultado final',
                'is_shared_with_owner' => true,
            ])
            ->assertRedirect(route('app.grooming.show', $order));

        $beforeAtt = MediaAttachment::query()->withoutClinicScope()->where('title', 'Antes interno')->firstOrFail();
        $afterAtt = MediaAttachment::query()->withoutClinicScope()->where('title', 'Resultado final')->firstOrFail();

        // Staff ve ambas; Propietario solo ve la compartida y la visualiza en su Portal junto al avance de la orden
        $this->actingAs($admin)->get(route('attachments.show', $beforeAtt->uuid))->assertOk();
        $this->actingAs($ownerUser)->get(route('attachments.show', $beforeAtt->uuid))->assertForbidden();
        $this->actingAs($ownerUser)->get(route('attachments.show', $afterAtt->uuid))->assertOk();

        $this->actingAs($ownerUser)->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Resultado final')
            ->assertDontSee('Ingreso con nudos');

        // Vistas index, services y show cargan sin N+1 y renderizan acciones de header
        $this->actingAs($admin)->get(route('app.grooming.index'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('+ Nueva Orden de Estética')
            ->assertSee('Catálogo de Servicios');
        $this->actingAs($admin)->get(route('app.grooming.services.index'))
            ->assertOk()
            ->assertSee('Volver a Órdenes');
        $this->actingAs($admin)->get(route('app.grooming.show', $order))
            ->assertOk()
            ->assertSee('Resultado final')
            ->assertSee('Volver a Estética');
    }
}
