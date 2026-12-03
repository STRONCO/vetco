<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_items', function (Blueprint $table): void {
            $table->decimal('original_unit_price', 12, 2)->nullable()->after('unit_price');
            $table->string('price_override_reason', 255)->nullable()->after('original_unit_price');
            $table->string('discount_type', 16)->default('amount')->after('price_override_reason');
            $table->decimal('discount_value', 12, 2)->default(0)->after('discount_type');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table): void {
            $table->dropColumn([
                'original_unit_price',
                'price_override_reason',
                'discount_type',
                'discount_value',
            ]);
        });
    }
};
