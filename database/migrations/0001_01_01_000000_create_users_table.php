<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinics', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name', 150);
            $table->string('legal_name', 200)->nullable();
            $table->string('tax_id', 30)->nullable();
            $table->string('country_code', 5)->default('52');
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('timezone', 64)->default('America/Mexico_City');
            $table->string('currency', 3)->default('MXN');
            $table->string('logo_path', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->string('code', 20);
            $table->string('name', 150);
            $table->string('phone', 30)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('google_maps_url', 500)->nullable();
            $table->boolean('is_main')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['clinic_id', 'code'], 'uq_branches_clinic_code');
            $table->index(['clinic_id', 'is_active'], 'idx_branches_clinic_active');
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('default_clinic_id')->nullable()->constrained('clinics')->nullOnDelete();
            $table->foreignId('default_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('name', 150);
            $table->string('email', 150)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('phone', 30)->nullable();
            $table->enum('user_type', ['staff', 'owner'])->default('staff');
            $table->string('professional_license', 60)->nullable();
            $table->string('specialty', 120)->nullable();
            $table->string('signature_path', 255)->nullable();
            $table->enum('ui_theme', ['dark', 'light', 'purple'])->default('dark');
            $table->enum('preferred_agenda_view', ['day', 'list', 'week', 'month'])->default('day');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['default_clinic_id', 'user_type', 'is_active'], 'idx_users_clinic_type');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table): void {
            $table->string('email', 150)->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id', 125)->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('clinic_user', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['clinic_id', 'user_id'], 'uq_clinic_user');
            $table->index(['clinic_id', 'branch_id'], 'idx_clinic_user_branch');
        });

        Schema::create('clinic_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->cascadeOnDelete();
            $table->string('setting_key', 100);
            $table->text('setting_value')->nullable();
            $table->enum('value_type', ['string', 'boolean', 'integer', 'json'])->default('string');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['clinic_id', 'setting_key'], 'uq_clinic_settings_key');
        });

        Schema::create('document_sequences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->constrained('clinics')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('doc_type', 40);
            $table->string('prefix', 20);
            $table->unsignedSmallInteger('fiscal_year');
            $table->unsignedInteger('last_number')->default(0);
            $table->unsignedTinyInteger('padding')->default(4);
            $table->timestamp('updated_at')->nullable();

            $table->unique(['clinic_id', 'branch_id', 'doc_type', 'fiscal_year'], 'uq_doc_sequences');
        });

        Schema::create('media_attachments', function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('clinic_id')->constrained('clinics');
            $table->string('attachable_type', 150);
            $table->unsignedBigInteger('attachable_id');
            $table->string('category', 50)->default('general');
            $table->string('title', 180)->nullable();
            $table->string('original_name', 255);
            $table->string('disk', 30)->default('private');
            $table->string('file_path', 500);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->boolean('is_shared_with_owner')->default(false);
            $table->timestamp('shared_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['clinic_id', 'attachable_type', 'attachable_id'], 'idx_media_morph');
            $table->index(['clinic_id', 'is_shared_with_owner'], 'idx_media_owner_share');
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinic_id')->nullable()->constrained('clinics')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 60);
            $table->string('auditable_type', 150);
            $table->unsignedBigInteger('auditable_id');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['clinic_id', 'created_at'], 'idx_audit_clinic_date');
            $table->index(['auditable_type', 'auditable_id'], 'idx_audit_morph');
            $table->index(['user_id', 'created_at'], 'idx_audit_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('media_attachments');
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('clinic_settings');
        Schema::dropIfExists('clinic_user');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('clinics');
    }
};
