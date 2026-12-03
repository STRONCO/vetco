<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_types', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->string('name', 100);
            $table->unsignedSmallInteger('default_duration_min')->default(30);
            $table->string('color_hex', 7)->default('#2dd4bf');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['clinic_id', 'name'], 'uq_appt_type_clinic_name');
        });

        Schema::create('appointments', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('calendar_share_token', 64)->unique();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('owner_id')->constrained('owners');
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('veterinarian_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('appointment_type_id')->constrained('appointment_types');
            $table->dateTime('scheduled_start');
            $table->dateTime('scheduled_end');
            $table->unsignedSmallInteger('duration_min')->default(30);
            $table->enum('priority', ['normal', 'urgente'])->default('normal');
            $table->enum('status', ['programada', 'confirmada', 'en_consulta', 'completada', 'no_asistio', 'cancelada'])->default('programada');
            $table->text('reason');
            $table->text('internal_notes')->nullable();
            $table->string('cancellation_reason', 255)->nullable();
            $table->boolean('is_notified')->default(false);
            $table->enum('last_notified_channel', ['whatsapp', 'email', 'gcal_link', 'manual'])->nullable();
            $table->timestamp('last_notified_at')->nullable();
            $table->boolean('is_shared_with_owner')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['clinic_id', 'branch_id', 'scheduled_start'], 'idx_appts_clinic_start');
            $table->index(['clinic_id', 'veterinarian_id', 'scheduled_start', 'scheduled_end', 'status'], 'idx_appts_vet_overlap');
            $table->index(['clinic_id', 'status', 'is_notified'], 'idx_appts_status_notified');
            $table->index(['clinic_id', 'patient_id'], 'idx_appts_patient');
        });

        Schema::create('appointment_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('appointment_id')->constrained('appointments')->cascadeOnDelete();
            $table->enum('channel', ['whatsapp', 'email', 'gcal_link', 'manual']);
            $table->string('recipient', 150)->nullable();
            $table->text('message_body')->nullable();
            $table->boolean('calendar_url_included')->default(true);
            $table->timestamp('sent_at')->useCurrent();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['clinic_id', 'appointment_id'], 'idx_reminders_appt');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_reminders');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('appointment_types');
    }
};
