<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Shops created through "Clone Me" (used on legal.morched.tn only; empty elsewhere).
        Schema::create('morched_tenants', function (Blueprint $table) {
            $table->id();
            $table->string('subdomain', 30)->unique();
            $table->string('shop_name');
            $table->string('owner_name');
            $table->string('email');
            $table->string('phone', 20);
            $table->text('cin_number');            // encrypted
            $table->text('date_of_birth');         // encrypted
            $table->string('cin_path')->nullable(); // encrypted file on the private disk
            $table->date('cin_delete_after')->nullable();
            $table->string('terms_version', 40);
            $table->timestamp('terms_accepted_at');
            $table->string('terms_ip', 45);

            $table->string('status', 20)->default('pending'); // pending|provisioning|ready|failed|suspended|deleted
            $table->string('provision_step', 30)->nullable();
            $table->text('provision_error')->nullable();
            $table->text('provision_secrets')->nullable(); // encrypted json, wiped when ready
            $table->string('status_token_hash', 64);
            $table->string('tenant_key_hash', 64);

            $table->string('db_name', 64)->nullable();
            $table->string('db_username', 32)->nullable();
            $table->string('coolify_app_uuid')->nullable();
            $table->string('llm_workspace_slug')->nullable();
            $table->string('llm_embed_uuid')->nullable();

            $table->timestamp('license_expires_at')->nullable();
            $table->unsignedSmallInteger('last_reminder_days')->nullable();
            $table->unsignedSmallInteger('last_delete_warning_days')->nullable();
            $table->string('suspended_reason')->nullable();
            $table->timestamp('deleted_data_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'license_expires_at']);
        });

        Schema::create('morched_license_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('morched_tenants')->cascadeOnDelete();
            $table->unsignedSmallInteger('days');
            $table->unsignedInteger('amount_millimes');
            $table->string('tracking_id', 50)->unique();
            $table->string('payment_id')->nullable()->unique();
            $table->string('status', 20)->default('pending'); // pending|paid|failed
            $table->timestamp('paid_at')->nullable();
            $table->string('payer_ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('morched_ai_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('morched_tenants')->cascadeOnDelete();
            $table->string('ref', 64);
            $table->string('location');
            $table->timestamps();

            $table->unique(['tenant_id', 'ref']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('morched_ai_documents');
        Schema::dropIfExists('morched_license_payments');
        Schema::dropIfExists('morched_tenants');
    }
};
