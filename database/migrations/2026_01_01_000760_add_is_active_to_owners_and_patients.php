<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('owners', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true)->after('portal_enabled');
            $table->index(['clinic_id', 'is_active'], 'idx_owners_clinic_active');
        });

        Schema::table('patients', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true)->after('deceased_at');
            $table->index(['clinic_id', 'is_active'], 'idx_patients_clinic_active');
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table): void {
            $table->dropIndex('idx_patients_clinic_active');
            $table->dropColumn('is_active');
        });

        Schema::table('owners', function (Blueprint $table): void {
            $table->dropIndex('idx_owners_clinic_active');
            $table->dropColumn('is_active');
        });
    }
};
