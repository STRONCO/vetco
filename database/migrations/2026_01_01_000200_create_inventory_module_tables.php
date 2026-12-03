<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->string('name', 100);
            $table->string('slug', 120);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['clinic_id', 'slug'], 'uq_prod_cat_clinic_slug');
        });

        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->string('name', 180);
            $table->string('tax_id', 30)->nullable();
            $table->string('contact_name', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('address', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['clinic_id', 'name'], 'idx_suppliers_clinic_name');
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->string('sku', 60);
            $table->string('barcode', 80)->nullable();
            $table->string('name', 180);
            $table->enum('item_type', ['medication', 'vaccine', 'supply', 'food', 'accessory', 'clinical_service'])->default('medication');
            $table->string('active_ingredient', 180)->nullable();
            $table->string('presentation', 120)->nullable();
            $table->string('unit_of_measure', 30)->default('pieza');
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('sale_price', 12, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(16.00);
            $table->decimal('min_stock', 12, 3)->default(0);
            $table->boolean('track_inventory')->default(true);
            $table->boolean('track_batches')->default(false);
            $table->boolean('requires_prescription')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['clinic_id', 'sku'], 'uq_products_clinic_sku');
            $table->index(['clinic_id', 'barcode'], 'idx_products_clinic_barcode');
            $table->index(['clinic_id', 'item_type', 'is_active'], 'idx_products_clinic_type');
        });

        Schema::create('product_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('batch_number', 80)->default('GENERAL');
            $table->date('expiration_date')->nullable();
            $table->decimal('quantity_on_hand', 12, 3)->default(0);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['branch_id', 'product_id', 'batch_number'], 'uq_batch_branch_prod_lot');
            $table->index(['clinic_id', 'branch_id', 'expiration_date'], 'idx_batch_expiration');
        });

        Schema::create('inventory_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('product_batch_id')->nullable()->constrained('product_batches')->nullOnDelete();
            $table->enum('movement_type', [
                'purchase', 'sale', 'clinical_dispense', 'hospital_dispense',
                'adjustment_in', 'adjustment_out', 'transfer_in', 'transfer_out',
                'expired', 'return',
            ]);
            $table->decimal('quantity_delta', 12, 3);
            $table->decimal('stock_after', 12, 3);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->string('reference_type', 150)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['clinic_id', 'branch_id', 'product_id', 'created_at'], 'idx_inv_mov_prod_date');
            $table->index(['reference_type', 'reference_id'], 'idx_inv_mov_ref');
        });

        Schema::create('purchase_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->string('order_number', 32);
            $table->string('supplier_invoice_ref', 80)->nullable();
            $table->date('ordered_at');
            $table->timestamp('received_at')->nullable();
            $table->enum('status', ['draft', 'ordered', 'received', 'cancelled'])->default('draft');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['clinic_id', 'order_number'], 'uq_po_clinic_number');
        });

        Schema::create('purchase_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->string('batch_number', 80)->nullable();
            $table->date('expiration_date')->nullable();
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_cost', 12, 2);
            $table->decimal('tax_rate', 5, 2)->default(16.00);
            $table->decimal('line_total', 12, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('product_batches');
        Schema::dropIfExists('products');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('product_categories');
    }
};
