<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kennels', function (Blueprint $table): void {
            $table->unsignedInteger('sort_order')->default(0)->after('status');
            $table->index(['branch_id', 'ward', 'sort_order'], 'idx_kennels_branch_ward_order');
        });
    }

    public function down(): void
    {
        Schema::table('kennels', function (Blueprint $table): void {
            $table->dropIndex('idx_kennels_branch_ward_order');
            $table->dropColumn('sort_order');
        });
    }
};
