<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The WhatsApp Business numbers table (model App\Models\WhatsappAccount).
     *
     * The table exists in production (created by the original WhatsApp platform
     * install, whose migration is not part of this repository) but not in fresh /
     * staging databases, which made every page that looks at the organisation's
     * WhatsApp number (click-to-WhatsApp workspace, campaign builder, Meta page,
     * Integrations → WhatsApp → Your number) fail with "table whatsapp_accounts
     * doesn't exist". This migration creates it only where it is missing.
     */
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_accounts')) {
            return;
        }

        Schema::create('whatsapp_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // App\Models\Business (its table is not part of this repository) — no FK on purpose.
            $table->unsignedBigInteger('business_id')->nullable()->index();
            $table->string('phone_number', 32)->nullable();
            $table->string('phone_number_id', 64)->nullable()->index();
            $table->string('waba_id', 64)->nullable()->index();
            $table->string('business_id_meta', 64)->nullable();
            $table->string('display_name', 160)->nullable();
            $table->text('access_token')->nullable();
            $table->string('quality_rating', 32)->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->string('webhook_url', 2048)->nullable();
            $table->string('webhook_secret', 128)->nullable();
            $table->json('settings')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamp('connected_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Never drops the table: in production it pre-dates this migration.
     */
    public function down(): void {}
};
