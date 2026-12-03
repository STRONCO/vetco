<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grooming_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('name', 150);
            $table->enum('pet_size', ['all', 'small', 'medium', 'large', 'xl'])->default('all');
            $table->unsignedSmallInteger('estimated_duration_min')->default(60);
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['clinic_id', 'is_active'], 'idx_groom_srv_clinic');
        });

        Schema::create('grooming_orders', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('branch_id')->constrained('branches');
            $table->string('order_number', 32);
            $table->foreignId('owner_id')->constrained('owners');
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('groomer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('scheduled_at');
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->enum('status', ['scheduled', 'checked_in', 'in_progress', 'ready_for_pickup', 'delivered', 'cancelled'])->default('scheduled');
            $table->string('coat_condition', 255)->nullable();
            $table->text('skin_findings')->nullable();
            $table->text('style_instructions')->nullable();
            $table->decimal('total_estimated', 12, 2)->default(0);
            $table->boolean('is_shared_with_owner')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['clinic_id', 'order_number'], 'uq_groom_clinic_number');
            $table->index(['clinic_id', 'branch_id', 'scheduled_at', 'status'], 'idx_groom_orders_date_status');
        });

        Schema::create('grooming_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('grooming_order_id')->constrained('grooming_orders')->cascadeOnDelete();
            $table->foreignId('grooming_service_id')->constrained('grooming_services');
            $table->string('service_name', 150);
            $table->decimal('price', 12, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grooming_order_items');
        Schema::dropIfExists('grooming_orders');
        Schema::dropIfExists('grooming_services');
    }
};
