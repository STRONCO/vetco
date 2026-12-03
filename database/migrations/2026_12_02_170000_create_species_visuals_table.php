<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('species_visuals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->cascadeOnDelete();
            $table->string('label', 120);
            $table->string('species_name', 80)->nullable();
            $table->string('breed_name', 120)->nullable();
            $table->text('match_terms');
            $table->string('accent_color', 20)->default('#3b82f6');
            $table->string('image_path', 255);
            $table->unsignedSmallInteger('priority')->default(100);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['clinic_id', 'is_active', 'priority'], 'species_visuals_clinic_active_priority_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('species_visuals');
    }
};
