<?php

namespace Database\Seeders;

use App\Core\Context\ClinicContext;
use App\Core\Support\FolioGenerator;
use App\Models\User;
use App\Modules\AuthRbac\Models\Branch;
use App\Modules\AuthRbac\Models\Clinic;
use App\Modules\Grooming\Models\GroomingOrder;
use App\Modules\Grooming\Models\GroomingOrderItem;
use App\Modules\Grooming\Models\GroomingService;
use App\Modules\Hospitalization\Models\Hospitalization;
use App\Modules\Hospitalization\Models\HospitalizationFlowsheet;
use App\Modules\Hospitalization\Models\HospitalizationMedication;
use App\Modules\Hospitalization\Models\Kennel;
use App\Modules\Patients\Models\Patient;
use Illuminate\Database\Seeder;

class Phase4DemoSeeder extends Seeder
{
    public function run(): void
    {
        $clinic = Clinic::query()->first();
        if (! $clinic) {
            return;
        }

        $branch = Branch::query()->where('clinic_id', $clinic->id)->first();
        if (! $branch) {
            return;
        }

        $context = app(ClinicContext::class);
        $context->set($clinic, $branch);

        $vet = User::query()->where('email', 'laura.gomez@vetco.mx')->first()
            ?? User::query()->where('user_type', 'staff')->first();

        // 1. Jaulas / Camas de Hospitalización
        $kennelDefs = [
            ['code' => 'GEN-01', 'name' => 'Jaula General 1', 'ward' => 'general', 'size' => 'medium', 'daily_rate' => 420.00, 'status' => 'available'],
            ['code' => 'GEN-02', 'name' => 'Jaula General 2', 'ward' => 'general', 'size' => 'large', 'daily_rate' => 520.00, 'status' => 'available'],
            ['code' => 'UCI-01', 'name' => 'Cuna Térmica UCI 1', 'ward' => 'icu', 'size' => 'medium', 'daily_rate' => 890.00, 'status' => 'available'],
            ['code' => 'FEL-01', 'name' => 'Cabina Felina Tranquila 1', 'ward' => 'feline', 'size' => 'small', 'daily_rate' => 480.00, 'status' => 'available'],
            ['code' => 'INF-01', 'name' => 'Aislamiento 1', 'ward' => 'infectious', 'size' => 'medium', 'daily_rate' => 650.00, 'status' => 'cleaning'],
            ['code' => 'REC-01', 'name' => 'Recuperación Post-Qx 1', 'ward' => 'recovery', 'size' => 'large', 'daily_rate' => 550.00, 'status' => 'available'],
        ];

        $kennels = [];
        foreach ($kennelDefs as $def) {
            $kennels[$def['code']] = Kennel::query()->firstOrCreate(
                ['clinic_id' => $clinic->id, 'branch_id' => $branch->id, 'code' => $def['code']],
                array_merge($def, ['clinic_id' => $clinic->id, 'branch_id' => $branch->id])
            );
        }

        // 2. Un paciente internado de demostración (si hay pacientes y no existe aún)
        $patients = Patient::query()->with('owner')->orderBy('id')->take(2)->get();
        $firstPatient = $patients->first();
        $secondPatient = $patients->skip(1)->first() ?? $firstPatient;

        if ($firstPatient && $vet && ! Hospitalization::query()->where('admission_number', 'HOSP-2026-0001')->exists()) {
            $uciKennel = $kennels['UCI-01'];
            $uciKennel->update(['status' => 'occupied']);
            $admissionNumber = app(FolioGenerator::class)->next($clinic->id, 'hospitalization', 'HOSP', null, 4, 2026);

            $hosp = Hospitalization::query()->create([
                'clinic_id' => $clinic->id,
                'branch_id' => $branch->id,
                'admission_number' => $admissionNumber,
                'owner_id' => $firstPatient->owner_id,
                'patient_id' => $firstPatient->id,
                'kennel_id' => $uciKennel->id,
                'attending_vet_id' => $vet->id,
                'admitted_at' => now()->subHours(5),
                'expected_discharge_at' => now()->addDay(),
                'triage_level' => 'guarded',
                'status' => 'admitted',
                'admission_reason' => 'Gastroenteritis aguda con deshidratación moderada (7%). Requiere fluidoterapia IV y antiemético.',
                'diet_instructions' => 'Ayuno de sólidos 8h; ofrecer pequeñas tomas de dieta blanda gastrointestinal tras tolerancia oral.',
                'is_shared_with_owner' => true,
            ]);

            HospitalizationFlowsheet::query()->create([
                'clinic_id' => $clinic->id,
                'hospitalization_id' => $hosp->id,
                'recorded_at' => now()->subHours(2),
                'temperature' => 38.6,
                'heart_rate' => 112,
                'respiratory_rate' => 26,
                'pain_score' => 2,
                'appetite' => 'low',
                'urination' => true,
                'defecation' => false,
                'vomiting' => false,
                'observations' => 'Paciente alerta, mucosas rosadas húmedas, buena respuesta a fluidoterapia con Ringer Lactato.',
                'is_shared_with_owner' => true,
                'created_by' => $vet->id,
            ]);

            HospitalizationMedication::query()->create([
                'clinic_id' => $clinic->id,
                'hospitalization_id' => $hosp->id,
                'medication_name' => 'Maropitant (Cerenia) 10mg/ml',
                'dosage' => '1.2 ml',
                'route' => 'SC',
                'scheduled_at' => now()->subHours(3),
                'administered_at' => now()->subHours(3),
                'administered_by' => $vet->id,
                'status' => 'administered',
                'notes' => 'Sin molestia en sitio de aplicación.',
                'created_by' => $vet->id,
            ]);

            HospitalizationMedication::query()->create([
                'clinic_id' => $clinic->id,
                'hospitalization_id' => $hosp->id,
                'medication_name' => 'Omeprazol IV',
                'dosage' => '10 mg',
                'route' => 'IV',
                'scheduled_at' => now()->addHours(2),
                'status' => 'scheduled',
                'notes' => 'Administrar lento diluido en 5ml SSF.',
                'created_by' => $vet->id,
            ]);
        }

        // 3. Catálogo de Servicios de Estética
        $serviceDefs = [
            ['name' => 'Baño Higiénico Completo', 'pet_size' => 'small', 'estimated_duration_min' => 50, 'price' => 320.00],
            ['name' => 'Baño + Corte Comercial', 'pet_size' => 'medium', 'estimated_duration_min' => 90, 'price' => 520.00],
            ['name' => 'Baño Medicado Dermatológico', 'pet_size' => 'all', 'estimated_duration_min' => 60, 'price' => 450.00],
            ['name' => 'Deslanado Profundo + Cepillado', 'pet_size' => 'large', 'estimated_duration_min' => 110, 'price' => 680.00],
            ['name' => 'Corte de Uñas y Limpieza de Oídos', 'pet_size' => 'all', 'estimated_duration_min' => 20, 'price' => 150.00],
        ];

        $createdServices = [];
        foreach ($serviceDefs as $def) {
            $createdServices[] = GroomingService::query()->firstOrCreate(
                ['clinic_id' => $clinic->id, 'name' => $def['name']],
                array_merge($def, ['clinic_id' => $clinic->id, 'is_active' => true])
            );
        }

        // 4. Órdenes de Estética Demo
        if ($secondPatient && $vet && count($createdServices) >= 2 && ! GroomingOrder::query()->where('order_number', 'EST-2026-0001')->exists()) {
            $srv1 = $createdServices[1];
            $srv2 = $createdServices[4];
            $orderNumber1 = app(FolioGenerator::class)->next($clinic->id, 'grooming_order', 'EST', $branch->id, 4, 2026);
            $order1 = GroomingOrder::query()->create([
                'clinic_id' => $clinic->id,
                'branch_id' => $branch->id,
                'order_number' => $orderNumber1,
                'owner_id' => $secondPatient->owner_id,
                'patient_id' => $secondPatient->id,
                'groomer_id' => $vet->id,
                'scheduled_at' => now()->addHours(1),
                'checked_in_at' => now()->subMinutes(20),
                'status' => 'in_progress',
                'coat_condition' => 'Nudos ligeros detrás de orejas, buena densidad.',
                'skin_findings' => 'Piel sana, sin ectoparásitos visibles.',
                'style_instructions' => 'Corte estilo cachorro, mantener carita redonda y cola esponjosa.',
                'total_estimated' => (float) $srv1->price + (float) $srv2->price,
                'is_shared_with_owner' => true,
            ]);

            foreach ([$srv1, $srv2] as $srv) {
                GroomingOrderItem::query()->create([
                    'grooming_order_id' => $order1->id,
                    'grooming_service_id' => $srv->id,
                    'service_name' => $srv->name,
                    'price' => $srv->price,
                ]);
            }
        }

        if ($firstPatient && $vet && count($createdServices) >= 3 && ! GroomingOrder::query()->where('order_number', 'EST-2026-0002')->exists()) {
            $srvMed = $createdServices[2];
            $orderNumber2 = app(FolioGenerator::class)->next($clinic->id, 'grooming_order', 'EST', $branch->id, 4, 2026);
            $order2 = GroomingOrder::query()->create([
                'clinic_id' => $clinic->id,
                'branch_id' => $branch->id,
                'order_number' => $orderNumber2,
                'owner_id' => $firstPatient->owner_id,
                'patient_id' => $firstPatient->id,
                'groomer_id' => $vet->id,
                'scheduled_at' => now()->addDay()->setTime(11, 0),
                'status' => 'scheduled',
                'coat_condition' => 'Piel sensible, usar shampoo dermatológico indicado.',
                'style_instructions' => 'Secado a temperatura tibia, evitar perfumes.',
                'total_estimated' => (float) $srvMed->price,
                'is_shared_with_owner' => false,
            ]);

            GroomingOrderItem::query()->create([
                'grooming_order_id' => $order2->id,
                'grooming_service_id' => $srvMed->id,
                'service_name' => $srvMed->name,
                'price' => $srvMed->price,
            ]);
        }
    }
}

