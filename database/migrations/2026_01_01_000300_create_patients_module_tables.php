<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owners', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('full_name', 180);
            $table->string('document_id', 50)->nullable();
            $table->string('phone', 30);
            $table->string('secondary_phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('tax_id', 30)->nullable();
            $table->string('tax_name', 200)->nullable();
            $table->string('tax_regime', 10)->nullable();
            $table->string('tax_postal_code', 10)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('portal_enabled')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['clinic_id', 'full_name'], 'idx_owners_clinic_name');
            $table->index(['clinic_id', 'phone'], 'idx_owners_clinic_phone');
            $table->index(['clinic_id', 'document_id'], 'idx_owners_clinic_doc');
            $table->unique(['clinic_id', 'user_id'], 'uq_owners_clinic_user');
        });

        Schema::create('patients', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('owner_id')->constrained('owners');
            $table->string('name', 120);
            $table->string('species', 60);
            $table->string('breed', 100)->nullable();
            $table->enum('sex', ['Macho', 'Hembra', 'Sin especificar'])->default('Sin especificar');
            $table->date('birth_date')->nullable();
            $table->boolean('is_birth_date_estimated')->default(false);
            $table->string('color', 100)->nullable();
            $table->decimal('current_weight_kg', 6, 2)->nullable();
            $table->string('microchip_number', 60)->nullable();
            $table->enum('reproductive_status', ['Entero', 'Esterilizado', 'Sin especificar'])->default('Sin especificar');
            $table->string('blood_type', 30)->nullable();
            $table->text('allergies')->nullable();
            $table->text('chronic_conditions')->nullable();
            $table->string('avatar_path', 255)->nullable();
            $table->boolean('is_deceased')->default(false);
            $table->date('deceased_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['clinic_id', 'owner_id'], 'idx_patients_clinic_owner');
            $table->index(['clinic_id', 'species'], 'idx_patients_clinic_species');
            $table->index(['clinic_id', 'name'], 'idx_patients_clinic_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
        Schema::dropIfExists('owners');
    }
};
