<?php

namespace Tests\Feature;

use App\Core\Models\MediaAttachment;
use App\Models\User;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Models\AppointmentType;
use App\Modules\Clinical\Models\ClinicalRecord;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use Database\Seeders\InitialClinicSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase2ClinicalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InitialClinicSeeder::class);
    }

    public function test_full_clinical_workflow_from_owner_to_appointment_record_notes_attachments_and_portal(): void
    {
        Storage::fake('private');

        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();
        $ownerUser = User::query()->where('email', 'propietario@vetco.mx')->firstOrFail();
        $owner = Owner::query()->withoutClinicScope()->where('user_id', $ownerUser->id)->firstOrFail();
        $type = AppointmentType::query()->withoutClinicScope()->firstOrFail();

        // 1. Crear paciente y registrar vacuna en cartilla
        $this->actingAs($vet)->post(route('app.patients.store'), [
            'owner_id' => $owner->id,
            'name' => 'Toby',
            'species' => 'Canino',
            'breed' => 'Beagle',
            'sex' => 'Macho',
            'birth_date' => '2023-03-10',
            'current_weight_kg' => 11.2,
            'reproductive_status' => 'Esterilizado',
        ])->assertRedirect();

        $patient = Patient::query()->withoutClinicScope()->where('name', 'Toby')->firstOrFail();

        $this->actingAs($vet)->post(route('app.patients.preventive.store', $patient), [
            'log_type' => 'vaccine',
            'applied_at' => today()->toDateString(),
            'next_due_at' => today()->addYear()->toDateString(),
            'product_name' => 'Rabia Anual',
            'brand' => 'Nobivac',
            'is_shared_with_owner' => true,
        ])->assertRedirect(route('app.patients.show', $patient));

        // 2. Agendar cita, validar detección de empalme y página pública Google Calendar (/c/{token})
        $this->actingAs($vet)->post(route('app.appointments.store'), [
            'patient_id' => $patient->id,
            'veterinarian_id' => $vet->id,
            'appointment_type_id' => $type->id,
            'scheduled_date' => today()->addDay()->toDateString(),
            'scheduled_time' => '10:00',
            'duration_min' => 30,
            'priority' => 'normal',
            'status' => 'programada',
            'reason' => 'Consulta dermatológica de control',
            'is_shared_with_owner' => true,
        ])->assertRedirect();

        // Empalme rechazado cuando allow_overlap no está marcado
        $this->actingAs($vet)->post(route('app.appointments.store'), [
            'patient_id' => $patient->id,
            'veterinarian_id' => $vet->id,
            'appointment_type_id' => $type->id,
            'scheduled_date' => today()->addDay()->toDateString(),
            'scheduled_time' => '10:15',
            'duration_min' => 30,
            'priority' => 'normal',
            'status' => 'programada',
            'reason' => 'Cita empalmada',
        ])->assertSessionHasErrors('scheduled_time');

        $appointment = Appointment::query()->withoutClinicScope()->where('patient_id', $patient->id)->firstOrFail();

        // Página pública para que el propietario agregue a Google Calendar sin .ics
        $this->get(route('appointments.calendar.share', $appointment->calendar_share_token))
            ->assertOk()
            ->assertSee('Agregar a mi Google Calendar')
            ->assertSee('calendar.google.com/calendar/render');

        // 3. Atender cita -> cambia a en_consulta y redirige a crear Historia Clínica
        $this->actingAs($vet)
            ->post(route('app.appointments.attend', $appointment))
            ->assertRedirect(route('app.clinical.create', ['appointment_id' => $appointment->id]));

        $this->assertSame('en_consulta', $appointment->fresh()->status);

        // 4. Guardar Historia Clínica de 8 secciones y completar la cita vinculada
        $this->actingAs($vet)->post(route('app.clinical.store'), [
            'consultation_date' => today()->toDateString(),
            'patient_id' => $patient->id,
            'appointment_id' => $appointment->id,
            'veterinarian_id' => $vet->id,
            'patient_weight_kg' => 11.5,
            'vet_name_snapshot' => $vet->name,
            'vet_license_snapshot' => 'CED-8424819',
            'chief_complaint' => 'Prurito auricular derecho desde hace 3 días.',
            'vital_fr' => '24',
            'vital_fc' => '98',
            'vital_temp' => 38.4,
            'organs' => ['oidos' => 'AN', 'ojos' => 'N'],
            'organ_findings' => 'Eritema leve en conducto auditivo derecho.',
            'problems' => [
                ['problem_description' => 'Prurito ótico', 'differential_diagnosis' => 'Otitis externa bacteriana'],
            ],
            'exams' => [
                'frotisPiel' => ['checked' => true, 'note' => 'Citología ótica'],
            ],
            'final_diagnosis' => 'Otitis externa leve',
            'treatments' => [
                [
                    'base_product' => 'Gotas óticas antibióticas',
                    'basic_dosage' => '4 gotas',
                    'presentation' => 'Frasco 15 mL',
                    'administration_route' => 'Ótica',
                    'frequency_duration' => 'Cada 12 h por 7 días',
                ],
            ],
            'status' => 'finalized',
            'is_shared_with_owner' => false,
            'complete_linked_appointment' => true,
        ])->assertRedirect();

        $record = ClinicalRecord::query()->withoutClinicScope()->where('patient_id', $patient->id)->firstOrFail();
        $this->assertStringStartsWith('HC-', $record->record_number);
        $this->assertSame('completada', $appointment->fresh()->status);
        $this->assertCount(1, $record->revisions);

        // 5. Agregar nota/anexo y subir archivo complementario privado (NO compartido inicialmente)
        $this->actingAs($vet)->post(route('app.clinical.notes.store', $record), [
            'note_type' => 'evolution',
            'title' => 'Seguimiento telefónico',
            'body' => 'Propietaria reporta mejoría al día 2.',
            'is_shared_with_owner' => true,
        ])->assertRedirect(route('app.clinical.show', $record));

        $fakePdf = UploadedFile::fake()->create('citologia_otica.pdf', 120, 'application/pdf');
        $this->actingAs($vet)->post(route('app.clinical.attachments.store', $record), [
            'file' => $fakePdf,
            'category' => 'lab_result',
            'title' => 'Citología Ótica',
            'is_shared_with_owner' => false,
        ])->assertRedirect(route('app.clinical.show', $record));

        $attachment = MediaAttachment::query()->withoutClinicScope()->firstOrFail();

        // Impresión oficial multi-página funciona
        $this->actingAs($vet)
            ->get(route('app.clinical.print', $record))
            ->assertOk()
            ->assertSee($record->record_number)
            ->assertSee('Otitis externa leve')
            ->assertSee('Seguimiento telefónico');

        // 6. Seguridad Portal de Propietarios: archivo NO compartido devuelve 403
        $this->actingAs($ownerUser)
            ->get(route('attachments.show', $attachment->uuid))
            ->assertForbidden();

        // Vet comparte historia y archivo -> ahora el propietario SÍ puede verlo y descargarlo
        $this->actingAs($vet)->patch(route('app.clinical.share', $record), [
            'is_shared_with_owner' => true,
            'owner_summary' => 'Aplicar 4 gotas cada 12 horas por 7 días.',
        ])->assertRedirect();

        $this->actingAs($vet)
            ->patch(route('app.clinical.attachments.share', [$record, $attachment]))
            ->assertRedirect();

        $tomorrowCompact = today()->addDay()->format('Ymd');

        $this->actingAs($ownerUser)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Toby')
            ->assertSee('Aplicar 4 gotas cada 12 horas por 7 días.')
            ->assertSee('Citología Ótica');

        // Validar que una cita futura a las 10:00 en Durango/CDMX (UTC-6) genera 16:00Z (10:00 AM local, no 4:00 AM)
        $appointment->refresh()->update(['status' => 'programada']);
        $this->actingAs($ownerUser)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee("dates={$tomorrowCompact}T160000Z%2F{$tomorrowCompact}T163000Z", false);

        $this->actingAs($ownerUser)
            ->get(route('attachments.show', $attachment->uuid))
            ->assertOk();

        // 7. CRUD de archivos: editar metadatos + reemplazar archivo borra el anterior del disco; eliminar borra el archivo físico
        $oldPath = $attachment->file_path;
        Storage::disk('private')->assertExists($oldPath);

        $this->actingAs($vet)
            ->put(route('app.clinical.attachments.update', [$record, $attachment]), [
                'title' => 'Citología Ótica Corregida',
                'category' => 'xray',
                'is_shared_with_owner' => '0',
                'file' => UploadedFile::fake()->create('citologia-v2.pdf', 300, 'application/pdf'),
            ])
            ->assertRedirect(route('app.clinical.show', $record));

        $attachment->refresh();
        $this->assertSame('Citología Ótica Corregida', $attachment->title);
        $this->assertSame('xray', $attachment->category);
        $this->assertFalse($attachment->is_shared_with_owner);
        $this->assertNotSame($oldPath, $attachment->file_path);
        Storage::disk('private')->assertMissing($oldPath);
        Storage::disk('private')->assertExists($attachment->file_path);

        $newPath = $attachment->file_path;
        $this->actingAs($vet)
            ->delete(route('app.clinical.attachments.destroy', [$record, $attachment]))
            ->assertRedirect(route('app.clinical.show', $record));

        Storage::disk('private')->assertMissing($newPath);
        $this->assertSoftDeleted('media_attachments', ['id' => $attachment->id]);

        // 8. Optimización automática de imágenes a WebP + redimensionado + descarga directa (?download=1)
        $this->actingAs($vet)
            ->post(route('app.clinical.attachments.store', $record), [
                'file' => UploadedFile::fake()->image('radiografia-torax.jpg', 2400, 1200),
                'category' => 'xray',
                'title' => 'Radiografía Tórax',
            ])
            ->assertRedirect(route('app.clinical.show', $record));

        $imgAtt = MediaAttachment::query()->withoutClinicScope()->latest('id')->firstOrFail();
        $this->assertSame('image/webp', $imgAtt->mime_type);
        $this->assertStringEndsWith('.webp', $imgAtt->file_path);
        $this->assertStringEndsWith('.webp', $imgAtt->original_name);
        Storage::disk('private')->assertExists($imgAtt->file_path);

        $downloadRes = $this->actingAs($vet)->get(route('attachments.show', ['uuid' => $imgAtt->uuid, 'download' => 1]));
        $downloadRes->assertOk();
        $this->assertStringContainsString('attachment', (string) $downloadRes->headers->get('content-disposition'));
    }

    public function test_can_save_clinical_record_draft_without_chief_complaint_and_finalize_later(): void
    {
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->firstOrFail();
        $owner = Owner::query()->withoutClinicScope()->firstOrFail();

        $this->actingAs($vet)->post(route('app.patients.store'), [
            'owner_id' => $owner->id,
            'name' => 'Kira',
            'species' => 'Canino',
            'breed' => 'Mestizo',
            'sex' => 'Hembra',
            'birth_date' => '2023-05-15',
            'current_weight_kg' => 9.5,
            'reproductive_status' => 'Entero',
        ])->assertRedirect();

        $patient = Patient::query()->withoutClinicScope()->where('name', 'Kira')->firstOrFail();

        // Guardar como finalizada sin chief_complaint debe fallar validación
        $this->actingAs($vet)->post(route('app.clinical.store'), [
            'consultation_date' => now()->toDateString(),
            'patient_id' => $patient->id,
            'veterinarian_id' => $vet->id,
            'vet_name_snapshot' => $vet->name,
            'vet_license_snapshot' => 'CED-12345',
            'status' => 'finalized',
        ])->assertSessionHasErrors('chief_complaint');

        // Guardar como borrador sin chief_complaint ni vet_license_snapshot debe funcionar
        $this->actingAs($vet)->post(route('app.clinical.store'), [
            'consultation_date' => now()->toDateString(),
            'patient_id' => $patient->id,
            'veterinarian_id' => $vet->id,
            'status' => 'draft',
        ])->assertRedirect();

        $draft = ClinicalRecord::query()->withoutClinicScope()->where('patient_id', $patient->id)->firstOrFail();
        $this->assertSame('draft', $draft->status);
        $this->assertSame('', $draft->chief_complaint);

        // Finalizar el borrador luego de completar los datos
        $this->actingAs($vet)->put(route('app.clinical.update', $draft), [
            'consultation_date' => now()->toDateString(),
            'patient_id' => $patient->id,
            'veterinarian_id' => $vet->id,
            'vet_name_snapshot' => $vet->name,
            'vet_license_snapshot' => 'CED-998877',
            'chief_complaint' => 'Revisión general y vacunación anual',
            'status' => 'finalized',
        ])->assertRedirect();

        $draft->refresh();
        $this->assertSame('finalized', $draft->status);
        $this->assertSame('Revisión general y vacunación anual', $draft->chief_complaint);
    }
}
