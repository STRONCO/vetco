<?php

namespace Database\Seeders;

use App\Core\Context\ClinicContext;
use App\Models\User;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Models\AppointmentType;
use App\Modules\AuthRbac\Models\Branch;
use App\Modules\AuthRbac\Models\Clinic;
use App\Modules\Clinical\Actions\SaveClinicalRecordAction;
use App\Modules\Clinical\Models\ClinicalRecord;
use App\Modules\Clinical\Models\ClinicalRecordNote;
use App\Modules\Patients\Models\Owner;
use App\Modules\Patients\Models\Patient;
use App\Modules\Patients\Models\PatientPreventiveLog;
use Illuminate\Database\Seeder;

class Phase2DemoSeeder extends Seeder
{
    public function run(): void
    {
        $clinic = Clinic::query()->first();
        $branch = Branch::query()->withoutGlobalScopes()->where('clinic_id', $clinic?->id)->first();
        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->first();

        if ($clinic === null || $branch === null || $vet === null) {
            return;
        }

        app(ClinicContext::class)->set($clinic, $branch);

        // Propietario 1 (vinculado al usuario del Portal propietario@vetco.mx)
        $owner1 = Owner::query()->where('email', 'propietario@vetco.mx')->first();
        if ($owner1 === null) {
            $owner1 = Owner::query()->create([
                'full_name' => 'Carolina Méndez Rojas',
                'document_id' => 'MERJ890514',
                'phone' => '6183678303',
                'email' => 'propietario@vetco.mx',
                'address' => 'Calle Negrete #318, Col. Centro, Durango',
                'portal_enabled' => true,
            ]);
        }

        $owner2 = Owner::query()->firstOrCreate(
            ['phone' => '6184125590'],
            [
                'full_name' => 'Andrés Felipe Torres',
                'document_id' => 'TOFA910322',
                'email' => 'andres.torres@ejemplo.mx',
                'address' => 'Blvd. Felipe Pescador #1204, Durango',
                'portal_enabled' => false,
            ]
        );

        $owner3 = Owner::query()->firstOrCreate(
            ['phone' => '6182907741'],
            [
                'full_name' => 'Mariana Salgado Prieto',
                'document_id' => 'SAPM950819',
                'email' => 'mariana.salgado@ejemplo.mx',
                'address' => 'Fracc. Lomas del Parque #214, Durango',
                'portal_enabled' => false,
            ]
        );

        // Pacientes demo
        $max = Patient::query()->firstOrCreate(
            ['owner_id' => $owner1->id, 'name' => 'Max'],
            [
                'species' => 'Canino',
                'breed' => 'Golden Retriever',
                'sex' => 'Macho',
                'birth_date' => '2022-05-14',
                'color' => 'Dorado',
                'current_weight_kg' => 29.40,
                'reproductive_status' => 'Esterilizado',
            ]
        );

        $luna = Patient::query()->firstOrCreate(
            ['owner_id' => $owner2->id, 'name' => 'Luna'],
            [
                'species' => 'Felino',
                'breed' => 'Doméstico Pelo Corto',
                'sex' => 'Hembra',
                'birth_date' => '2023-08-22',
                'color' => 'Atigrado gris',
                'current_weight_kg' => 4.10,
                'reproductive_status' => 'Esterilizado',
            ]
        );

        $rocky = Patient::query()->firstOrCreate(
            ['owner_id' => $owner3->id, 'name' => 'Rocky'],
            [
                'species' => 'Canino',
                'breed' => 'Bulldog Francés',
                'sex' => 'Macho',
                'birth_date' => '2024-02-10',
                'color' => 'Atigrado oscuro',
                'current_weight_kg' => 11.80,
                'reproductive_status' => 'Entero',
            ]
        );

        // Cartilla preventiva para Max (visible en Portal)
        PatientPreventiveLog::query()->firstOrCreate(
            ['patient_id' => $max->id, 'log_type' => 'vaccine', 'product_name' => 'Nobivac DHPPi+RL'],
            [
                'applied_at' => today()->subMonths(4),
                'next_due_at' => today()->addMonths(8),
                'brand' => 'MSD Salud Animal',
                'batch_number' => 'B8421',
                'is_shared_with_owner' => true,
            ]
        );

        PatientPreventiveLog::query()->firstOrCreate(
            ['patient_id' => $max->id, 'log_type' => 'deworming', 'product_name' => 'Drontal Plus'],
            [
                'applied_at' => today()->subMonths(2),
                'next_due_at' => today()->addMonth(),
                'brand' => 'Elanco',
                'is_shared_with_owner' => true,
            ]
        );

        // Citas demo para hoy y mañana
        $controlType = AppointmentType::query()->where('name', 'Control post-tratamiento')->first()
            ?? AppointmentType::query()->first();
        $urgencyType = AppointmentType::query()->where('name', 'Urgencia')->first() ?? $controlType;
        $vaccineType = AppointmentType::query()->where('name', 'Vacunación')->first() ?? $controlType;

        if ($controlType !== null && Appointment::query()->count() === 0) {
            Appointment::query()->create([
                'branch_id' => $branch->id,
                'owner_id' => $owner1->id,
                'patient_id' => $max->id,
                'veterinarian_id' => $vet->id,
                'appointment_type_id' => $controlType->id,
                'scheduled_start' => today()->setTime(11, 0),
                'scheduled_end' => today()->setTime(11, 30),
                'duration_min' => 30,
                'priority' => 'normal',
                'status' => 'confirmada',
                'reason' => 'Control de gastroenteritis e hidratación (revisión a 48 h)',
                'internal_notes' => 'Verificar tolerancia a dieta blanda y peso actual.',
                'is_notified' => true,
                'last_notified_channel' => 'whatsapp',
                'last_notified_at' => now()->subHour(),
                'is_shared_with_owner' => true,
            ]);

            Appointment::query()->create([
                'branch_id' => $branch->id,
                'owner_id' => $owner3->id,
                'patient_id' => $rocky->id,
                'veterinarian_id' => $vet->id,
                'appointment_type_id' => $urgencyType->id,
                'scheduled_start' => today()->setTime(13, 0),
                'scheduled_end' => today()->setTime(13, 45),
                'duration_min' => 45,
                'priority' => 'urgente',
                'status' => 'programada',
                'reason' => 'Episodio de tos persistente tras guardería canina',
                'internal_notes' => 'Preparar nebulizador antes del ingreso.',
                'is_notified' => false,
                'is_shared_with_owner' => true,
            ]);

            Appointment::query()->create([
                'branch_id' => $branch->id,
                'owner_id' => $owner2->id,
                'patient_id' => $luna->id,
                'veterinarian_id' => $vet->id,
                'appointment_type_id' => $vaccineType->id,
                'scheduled_start' => today()->addDay()->setTime(10, 30),
                'scheduled_end' => today()->addDay()->setTime(11, 0),
                'duration_min' => 30,
                'priority' => 'normal',
                'status' => 'programada',
                'reason' => 'Refuerzo anual felino triple + revisión dermatológica',
                'is_notified' => false,
                'is_shared_with_owner' => true,
            ]);
        }

        // Historia Clínica oficial completa para Max (compartida en el Portal del Propietario)
        if (ClinicalRecord::query()->count() === 0) {
            $saveAction = app(SaveClinicalRecordAction::class);
            $record = $saveAction->execute([
                'consultation_date' => today()->subDays(2)->toDateString(),
                'patient_id' => $max->id,
                'veterinarian_id' => $vet->id,
                'patient_weight_kg' => 29.4,
                'vet_name_snapshot' => $vet->name,
                'vet_license_snapshot' => $vet->professional_license ?: 'CED-8424819',
                'anam_last_deworming' => 'Drontal Plus (hace 2 meses)',
                'anam_vaccines' => 'Nobivac DHPPi+RL · Lote B8421',
                'anam_previous_illnesses' => 'Otitis externa leve en 2024, resuelta sin secuelas.',
                'anam_evolution' => 'Inicio hace 24 horas con 3 episodios de emesis y heces blandas.',
                'anam_feeding' => 'Concentrado premium adulto 2 veces al día; comió restos de comida casera.',
                'anam_reproductive_history' => 'Esterilizado',
                'chief_complaint' => 'Vómitos esporádicos desde ayer en la noche, disminución del apetito y decaimiento leve tras ingerir alimento grasoso.',
                'vital_fr' => '26',
                'vital_fc' => '104',
                'vital_temp' => 38.7,
                'vital_pulse' => 'Fuerte y concordante',
                'vital_tlc' => '2 seg',
                'vital_lymph_nodes' => 'Normales a la palpación',
                'vital_mucous_membranes' => 'Rosadas, levemente secas',
                'vital_attitude' => 'Alerta',
                'vital_attitude_notes' => 'Dócil y colaborador',
                'organs' => [
                    'estadoGeneral' => 'N',
                    'hidratacion' => 'AN',
                    'tegumentario' => 'N',
                    'ojos' => 'N',
                    'oidos' => 'N',
                    'nariz' => 'N',
                    'digestivo' => 'AN',
                    'respiratorio' => 'N',
                    'nervioso' => 'N',
                    'musculoesqueletico' => 'N',
                    'cardiovascular' => 'N',
                    'genitourinario' => 'N',
                ],
                'organ_findings' => 'Deshidratación estimada del 5%. Leve molestia a la palpación abdominal craneal y borborigmos aumentados.',
                'problems' => [
                    ['problem_description' => 'Emesis aguda', 'differential_diagnosis' => 'Gastroenteritis aguda por indiscreción alimentaria'],
                    ['problem_description' => 'Deshidratación leve (5%)', 'differential_diagnosis' => 'Pancreatitis aguda leve'],
                ],
                'exams' => [
                    'cuadroHematico' => ['checked' => true, 'note' => 'Hemoconcentración leve'],
                    'quimicaSanguinea' => ['checked' => true, 'note' => 'Perfil hepático y renal normal'],
                ],
                'diagnostic_test_findings' => 'Hematocrito en 54%, leucocitos normales.',
                'final_diagnosis' => 'Gastroenteritis aguda secundaria a indiscreción alimentaria.',
                'treatments' => [
                    [
                        'base_product' => 'Maropitant (Cerenia)',
                        'basic_dosage' => '1 mg/kg',
                        'presentation' => 'Solución inyectable 10 mg/mL',
                        'administration_route' => 'Subcutánea (SC)',
                        'frequency_duration' => 'Dosis única en clínica',
                    ],
                    [
                        'base_product' => 'Omeprazol',
                        'basic_dosage' => '1 mg/kg',
                        'presentation' => 'Cápsulas 20 mg',
                        'administration_route' => 'Oral (PO)',
                        'frequency_duration' => 'Cada 24 h por 5 días en ayunas',
                    ],
                ],
                'status' => 'finalized',
                'is_shared_with_owner' => true,
                'owner_summary' => 'Max presenta gastroenteritis leve. Mantener dieta blanda (pollo hervido sin grasa y arroz) en porciones pequeñas durante 3 días y agua fresca constante.',
            ]);

            ClinicalRecordNote::query()->create([
                'clinic_id' => $clinic->id,
                'clinical_record_id' => $record->id,
                'note_type' => 'owner_instruction',
                'title' => 'Indicaciones de alarma en casa',
                'body' => 'Acudir de inmediato si vuelve a vomitar más de 2 veces en 12 horas o rechaza el agua.',
                'is_shared_with_owner' => true,
                'shared_at' => now(),
                'created_by' => $vet->id,
                'updated_by' => $vet->id,
            ]);
        }
    }
}
