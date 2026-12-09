<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Campaigns: one message to a segment of leads over email, WhatsApp (links or
 * the connected WhatsApp Business number) or SMS. Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bulk_campaigns')) {
            Schema::create('bulk_campaigns', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('name', 160);
                $table->string('channel', 20)->index();            // email | whatsapp | sms
                $table->string('whatsapp_mode', 10)->nullable();    // links | api (channel = whatsapp)
                $table->string('audience', 20)->default('all');     // all | open | won | mine
                $table->string('subject', 200)->nullable();
                $table->text('body');
                $table->string('template_name', 120)->nullable();   // WhatsApp API mode
                $table->string('template_language', 10)->nullable();
                $table->boolean('personalise')->default(true);
                $table->string('status', 20)->default('draft')->index();
                $table->unsignedInteger('total_count')->default(0);
                $table->unsignedInteger('sent_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->dateTime('started_at')->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->text('error')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('bulk_campaign_recipients')) {
            Schema::create('bulk_campaign_recipients', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('campaign_id')->index();
                $table->unsignedBigInteger('lead_id')->nullable();
                $table->string('name', 160)->nullable();
                $table->string('contact', 190)->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending | sent | failed | skipped
                $table->string('error', 255)->nullable();
                $table->dateTime('sent_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bulk_campaign_recipients');
        Schema::dropIfExists('bulk_campaigns');
    }
};
