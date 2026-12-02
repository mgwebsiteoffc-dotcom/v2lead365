<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Click-to-WhatsApp ad campaigns created from the Lead365 dashboard
 * (Ads-Manager-style builder). One row = one Meta campaign + ad set + creative
 * + ad; the Meta ids are stored after each publish step so a partial failure
 * can be resumed instead of duplicated.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meta_ad_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meta_integration_id')->nullable()->constrained('meta_integrations')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // Setup
            $table->string('page_id', 40);
            $table->string('page_name', 160)->nullable();
            $table->string('ad_account_id', 40);
            $table->string('ad_account_name', 160)->nullable();
            $table->string('whatsapp_phone', 24)->nullable();
            $table->string('name', 191);
            $table->string('objective', 40)->default('OUTCOME_ENGAGEMENT');
            $table->string('publish_mode', 20)->default('paused'); // active | paused
            $table->string('currency', 3)->default('INR');

            // Local lifecycle: draft | publishing | active | paused | error | deleted
            $table->string('status', 20)->default('draft')->index();
            // Meta's view of the ad (ACTIVE, PAUSED, IN_PROCESS, DISAPPROVED, ...).
            $table->string('effective_status', 40)->nullable();
            $table->text('last_error')->nullable();

            // Meta object ids (filled progressively during publish)
            $table->string('meta_campaign_id', 40)->nullable();
            $table->string('meta_adset_id', 40)->nullable();
            $table->string('meta_creative_id', 40)->nullable();
            $table->string('meta_ad_id', 40)->nullable()->index();
            $table->string('image_hash', 64)->nullable();

            // Budget & schedule (amounts in the account currency, major units)
            $table->string('budget_type', 10)->default('daily'); // daily | lifetime
            $table->unsignedInteger('budget_amount')->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('timezone', 64)->nullable();

            // Targeting: {countries: [], age_min, age_max, genders: []}
            $table->json('targeting')->nullable();
            // Creative: {headline, primary_text, description, cta, welcome_message, greeting, image_url, image_path, ice_breakers: [], ai: {prompt, model}}
            $table->json('creative')->nullable();

            // Metrics from Meta insights (last sync)
            $table->decimal('spend', 12, 2)->default(0);
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->unsignedBigInteger('conversations')->default(0);

            $table->timestamp('published_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'status']);
            $table->index(['organization_id', 'meta_ad_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_ad_campaigns');
    }
};
