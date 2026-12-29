<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Platform-wide industry presets edited by the super admin: the default wording,
 * lead fields and intent-signal set for every organisation of that industry.
 * Falls back to config/leadflow.php when no row exists for an industry.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('industry_presets')) {
            Schema::create('industry_presets', function (Blueprint $table) {
                $table->id();
                $table->string('industry', 40)->unique(); // key from config('leadflow.industries')
                $table->json('vocabulary')->nullable();   // booking / payment / payment_long / customer
                $table->json('lead_fields')->nullable();  // ordered list of lead fields
                $table->json('intent_signals')->nullable(); // ordered list of intent signals (key, label, points, description)
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('industry_presets');
    }
};
