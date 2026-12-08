<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table): void {
            $table->decimal('current_weight_kg', 8, 3)->nullable()->change();
        });

        Schema::table('patient_preventive_logs', function (Blueprint $table): void {
            $table->decimal('weight_kg', 8, 3)->nullable()->change();
        });

        Schema::table('clinical_records', function (Blueprint $table): void {
            $table->decimal('patient_weight_kg', 8, 3)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table): void {
            $table->decimal('current_weight_kg', 6, 2)->nullable()->change();
        });

        Schema::table('patient_preventive_logs', function (Blueprint $table): void {
            $table->decimal('weight_kg', 6, 2)->nullable()->change();
        });

        Schema::table('clinical_records', function (Blueprint $table): void {
            $table->decimal('patient_weight_kg', 6, 2)->nullable()->change();
        });
    }
};
