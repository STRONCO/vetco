<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinical_records', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('branch_id')->constrained('branches');
            $table->string('record_number', 32);
            $table->date('consultation_date');
            $table->foreignId('owner_id')->constrained('owners');
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('veterinarian_id')->constrained('users');
            $table->decimal('patient_weight_kg', 6, 2)->nullable();
            $table->string('vet_name_snapshot', 150);
            $table->string('vet_license_snapshot', 60);

            // Sección 2: Anamnésicos
            $table->string('anam_last_deworming', 255)->nullable();
            $table->string('anam_vaccines', 255)->nullable();
            $table->text('anam_previous_illnesses')->nullable();
            $table->text('anam_previous_treatments')->nullable();
            $table->text('anam_evolution')->nullable();
            $table->text('anam_feeding')->nullable();
            $table->enum('anam_reproductive_history', ['Entero', 'Esterilizado', 'Sin especificar'])->nullable();
            $table->string('anam_last_heat', 100)->nullable();
            $table->string('anam_last_birth', 100)->nullable();

            // Sección 3: Motivo de Consulta
            $table->text('chief_complaint');

            // Sección 4: Constantes Fisiológicas / Examen Clínico
            $table->string('vital_fr', 30)->nullable();
            $table->string('vital_fc', 30)->nullable();
            $table->decimal('vital_temp', 4, 1)->nullable();
            $table->string('vital_pulse', 120)->nullable();
            $table->string('vital_tlc', 60)->nullable();
            $table->string('vital_lymph_nodes', 150)->nullable();
            $table->string('vital_mucous_membranes', 150)->nullable();
            $table->enum('vital_attitude', ['Alerta', 'Letárgico', 'Estuporoso', 'Comatoso', 'Otro'])->nullable();
            $table->string('vital_attitude_notes', 255)->nullable();

            // Secciones 5, 7 y 8: Hallazgos y Diagnóstico Final
            $table->text('organ_findings')->nullable();
            $table->text('diagnostic_test_findings')->nullable();
            $table->text('final_diagnosis')->nullable();

            // Estado y Portal de Propietarios
            $table->enum('status', ['draft', 'finalized'])->default('finalized');
            $table->boolean('is_shared_with_owner')->default(false);
            $table->text('owner_summary')->nullable();
            $table->timestamp('shared_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['clinic_id', 'record_number'], 'uq_cr_clinic_number');
            $table->index(['clinic_id', 'consultation_date'], 'idx_cr_clinic_date');
            $table->index(['clinic_id', 'patient_id', 'consultation_date'], 'idx_cr_patient_date');
            $table->index(['clinic_id', 'owner_id', 'is_shared_with_owner'], 'idx_cr_owner_share');
            $table->index('appointment_id', 'idx_cr_appointment');
        });

        Schema::create('clinical_organ_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinical_record_id')->constrained('clinical_records')->cascadeOnDelete();
            $table->string('system_key', 40);
            $table->enum('status', ['N', 'AN', 'NE'])->default('NE');
            $table->string('notes', 255)->nullable();

            $table->unique(['clinical_record_id', 'system_key'], 'uq_organ_record_key');
        });

        Schema::create('clinical_problems', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinical_record_id')->constrained('clinical_records')->cascadeOnDelete();
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->string('problem_description', 255)->nullable();
            $table->string('differential_diagnosis', 255)->nullable();

            $table->index(['clinical_record_id', 'sort_order'], 'idx_problems_cr');
        });

        Schema::create('clinical_complementary_exams', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinical_record_id')->constrained('clinical_records')->cascadeOnDelete();
            $table->string('exam_key', 40);
            $table->boolean('is_requested')->default(true);
            $table->enum('result_status', ['requested', 'in_progress', 'completed'])->default('requested');
            $table->string('notes', 255)->nullable();

            $table->unique(['clinical_record_id', 'exam_key'], 'uq_exam_record_key');
        });

        Schema::create('clinical_treatments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinical_record_id')->constrained('clinical_records')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->string('base_product', 180);
            $table->string('basic_dosage', 120)->nullable();
            $table->string('presentation', 120)->nullable();
            $table->string('administration_route', 80)->nullable();
            $table->string('frequency_duration', 180)->nullable();
            $table->decimal('dispensed_quantity', 10, 3)->nullable();

            $table->index(['clinical_record_id', 'sort_order'], 'idx_treatments_cr');
        });

        Schema::create('clinical_record_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('clinical_record_id')->constrained('clinical_records')->cascadeOnDelete();
            $table->enum('note_type', ['evolution', 'addendum', 'lab_interpretation', 'owner_instruction'])->default('evolution');
            $table->string('title', 180)->nullable();
            $table->text('body');
            $table->boolean('is_shared_with_owner')->default(false);
            $table->timestamp('shared_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['clinical_record_id', 'created_at'], 'idx_cr_notes_record');
        });

        Schema::create('clinical_record_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinical_record_id')->constrained('clinical_records')->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('change_reason', 255)->nullable();
            $table->json('snapshot_json');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['clinical_record_id', 'version_number'], 'uq_cr_revision_ver');
        });

        Schema::create('patient_preventive_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('clinical_record_id')->nullable()->constrained('clinical_records')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->enum('log_type', ['vaccine', 'deworming', 'weight']);
            $table->date('applied_at');
            $table->date('next_due_at')->nullable();
            $table->string('product_name', 150)->nullable();
            $table->string('brand', 100)->nullable();
            $table->string('batch_number', 80)->nullable();
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->string('notes', 255)->nullable();
            $table->boolean('is_shared_with_owner')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['clinic_id', 'patient_id', 'log_type', 'applied_at'], 'idx_preventive_patient_type');
            $table->index(['clinic_id', 'next_due_at'], 'idx_preventive_due');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_preventive_logs');
        Schema::dropIfExists('clinical_record_revisions');
        Schema::dropIfExists('clinical_record_notes');
        Schema::dropIfExists('clinical_treatments');
        Schema::dropIfExists('clinical_complementary_exams');
        Schema::dropIfExists('clinical_problems');
        Schema::dropIfExists('clinical_organ_assessments');
        Schema::dropIfExists('clinical_records');
    }
};
