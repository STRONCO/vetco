<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('species_visuals', function (Blueprint $table): void {
            $table->string('built_in_key', 40)->nullable()->after('clinic_id');
            $table->unique(['clinic_id', 'built_in_key'], 'species_visuals_clinic_builtin_unique');
        });
    }

    public function down(): void
    {
        Schema::table('species_visuals', function (Blueprint $table): void {
            $table->dropUnique('species_visuals_clinic_builtin_unique');
            $table->dropColumn('built_in_key');
        });
    }
};
