<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_ads_integrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();

            // OAuth
            $table->string('google_email')->nullable();
            $table->text('access_token')->nullable();
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();

            // Assets: customer accounts + lead form assets
            $table->json('accessible_accounts')->nullable();
            $table->string('customer_id')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('login_customer_id')->nullable();
            $table->string('currency_code', 8)->nullable();
            $table->string('time_zone')->nullable();
            $table->json('available_forms')->nullable();
            $table->json('selected_form_ids')->nullable();
            $table->json('conversion_actions')->nullable();

            // Lead capture (webhook)
            $table->string('webhook_token', 64)->unique();
            $table->text('webhook_key');
            $table->timestamp('webhook_verified_at')->nullable();
            $table->timestamp('last_webhook_at')->nullable();

            // State
            $table->string('status', 32)->default('connected'); // connected | reauth_required
            $table->text('last_error')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamp('last_full_sync_at')->nullable();
            $table->unsignedInteger('total_leads_synced')->default(0);
            $table->timestamps();

            $table->index(['organization_id', 'is_active']);
        });

        Schema::create('google_ads_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('google_ads_integration_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['manual', 'webhook', 'scheduled', 'date_range']);
            $table->integer('leads_fetched')->default(0);
            $table->integer('leads_created')->default(0);
            $table->integer('leads_updated')->default(0);
            $table->integer('leads_skipped')->default(0);
            $table->timestamp('date_from')->nullable();
            $table->timestamp('date_to')->nullable();
            $table->json('form_ids')->nullable();
            $table->enum('status', ['pending', 'running', 'completed', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->integer('duration_seconds')->default(0);
            $table->timestamps();

            $table->index(['organization_id', 'created_at']);
        });

        // Offline Conversion Import (OCI) uploads
        Schema::create('google_conversion_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pipeline_stage_id')->nullable()->constrained()->nullOnDelete();
            $table->string('conversion_action');
            $table->string('conversion_action_name')->nullable();
            $table->string('gclid');
            $table->decimal('conversion_value', 12, 2)->nullable();
            $table->string('currency_code', 8)->nullable();
            $table->enum('status', ['pending', 'sent', 'failed', 'skipped'])->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('error_message')->nullable();
            $table->json('response')->nullable();
            $table->boolean('is_auto_triggered')->default(true);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['lead_id', 'conversion_action'], 'google_conv_lead_action_unique');
            $table->index(['organization_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_conversion_events');
        Schema::dropIfExists('google_ads_sync_logs');
        Schema::dropIfExists('google_ads_integrations');
    }
};
