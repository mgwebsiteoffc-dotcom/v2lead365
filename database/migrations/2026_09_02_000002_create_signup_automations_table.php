<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signup_automations', function (Blueprint $table) {
            $table->id();
            $table->string('name');

            // signup_completed | signup_abandoned | trial_ending | trial_expired
            $table->string('trigger_event')->index();

            $table->unsignedInteger('delay_minutes')->default(0);

            // only meaningful for signup_abandoned
            $table->unsignedInteger('abandon_after_hours')->nullable();
            // only meaningful for trial_ending
            $table->unsignedInteger('trial_days_before')->nullable();

            $table->string('template_name');
            $table->json('body_params')->nullable();
            $table->json('conditions')->nullable();

            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('send_count')->default(0);
            $table->timestamp('last_sent_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signup_automations');
    }
};
