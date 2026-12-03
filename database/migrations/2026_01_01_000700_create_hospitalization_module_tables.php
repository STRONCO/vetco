<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kennels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('branch_id')->constrained('branches');
            $table->string('code', 30);
            $table->string('name', 100);
            $table->enum('ward', ['general', 'infectious', 'icu', 'feline', 'recovery'])->default('general');
            $table->enum('size', ['small', 'medium', 'large', 'xl'])->default('medium');
            $table->decimal('daily_rate', 12, 2)->default(0);
            $table->enum('status', ['available', 'occupied', 'cleaning', 'maintenance'])->default('available');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['branch_id', 'code'], 'uq_kennels_branch_code');
        });

        Schema::create('hospitalizations', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('branch_id')->constrained('branches');
            $table->string('admission_number', 32);
            $table->foreignId('owner_id')->constrained('owners');
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('clinical_record_id')->nullable()->constrained('clinical_records')->nullOnDelete();
            $table->foreignId('kennel_id')->nullable()->constrained('kennels')->nullOnDelete();
            $table->foreignId('attending_vet_id')->constrained('users');
            $table->timestamp('admitted_at');
            $table->timestamp('expected_discharge_at')->nullable();
            $table->timestamp('discharged_at')->nullable();
            $table->enum('triage_level', ['stable', 'guarded', 'critical'])->default('stable');
            $table->enum('status', ['admitted', 'discharged', 'referred', 'deceased', 'cancelled'])->default('admitted');
            $table->text('admission_reason');
            $table->text('diet_instructions')->nullable();
            $table->text('discharge_summary')->nullable();
            $table->boolean('is_shared_with_owner')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['clinic_id', 'admission_number'], 'uq_hosp_clinic_number');
            $table->index(['clinic_id', 'branch_id', 'status'], 'idx_hosp_active');
        });

        Schema::create('hospitalization_flowsheets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('hospitalization_id')->constrained('hospitalizations')->cascadeOnDelete();
            $table->timestamp('recorded_at');
            $table->decimal('temperature', 4, 1)->nullable();
            $table->unsignedSmallInteger('heart_rate')->nullable();
            $table->unsignedSmallInteger('respiratory_rate')->nullable();
            $table->unsignedTinyInteger('pain_score')->nullable();
            $table->enum('appetite', ['none', 'low', 'normal', 'assisted'])->nullable();
            $table->boolean('urination')->nullable();
            $table->boolean('defecation')->nullable();
            $table->boolean('vomiting')->default(false);
            $table->text('observations')->nullable();
            $table->boolean('is_shared_with_owner')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['hospitalization_id', 'recorded_at'], 'idx_flowsheet_hosp_time');
        });

        Schema::create('hospitalization_medications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('hospitalization_id')->constrained('hospitalizations')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('medication_name', 180);
            $table->string('dosage', 100);
            $table->string('route', 60)->nullable();
            $table->timestamp('scheduled_at');
            $table->timestamp('administered_at')->nullable();
            $table->foreignId('administered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['scheduled', 'administered', 'skipped'])->default('scheduled');
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['hospitalization_id', 'status', 'scheduled_at'], 'idx_hosp_meds_schedule');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hospitalization_medications');
        Schema::dropIfExists('hospitalization_flowsheets');
        Schema::dropIfExists('hospitalizations');
        Schema::dropIfExists('kennels');
    }
};
