<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add stage_event_map to pipeline_stages table directly
        Schema::table('pipeline_stages', function (Blueprint $table) {
            $table->string('meta_event_name')->nullable()->after('is_lost');
            $table->decimal('meta_event_value_multiplier', 5, 2)->default(1)->after('meta_event_name');
            $table->boolean('meta_event_enabled')->default(false)->after('meta_event_value_multiplier');
        });

        // Add tracking columns to leads
        Schema::table('leads', function (Blueprint $table) {
            $table->json('meta_events_sent')->nullable()->after('meta_lead_id');
            $table->string('fbclid')->nullable()->after('meta_events_sent');
            $table->string('fbc')->nullable()->after('fbclid');
            $table->string('fbp')->nullable()->after('fbc');
            $table->string('utm_source')->nullable()->after('fbp');
            $table->string('utm_medium')->nullable()->after('utm_source');
            $table->string('utm_campaign')->nullable()->after('utm_medium');
            $table->string('utm_content')->nullable()->after('utm_campaign');
            $table->string('utm_term')->nullable()->after('utm_content');
            $table->string('landing_page_url')->nullable()->after('utm_term');
            $table->string('user_agent')->nullable()->after('landing_page_url');
            $table->string('ip_address')->nullable()->after('user_agent');
        });

        // Add event quality tracking
        Schema::table('meta_conversion_events', function (Blueprint $table) {
            $table->foreignId('pipeline_stage_id')->nullable()->after('lead_id');
            $table->string('event_quality')->nullable()->after('status');
            $table->boolean('is_auto_triggered')->default(false)->after('event_quality');
        });
    }

    public function down(): void
    {
        Schema::table('pipeline_stages', function (Blueprint $table) {
            $table->dropColumn(['meta_event_name', 'meta_event_value_multiplier', 'meta_event_enabled']);
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['meta_events_sent', 'fbclid', 'fbc', 'fbp',
                'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term',
                'landing_page_url', 'user_agent', 'ip_address']);
        });

        Schema::table('meta_conversion_events', function (Blueprint $table) {
            $table->dropColumn(['pipeline_stage_id', 'event_quality', 'is_auto_triggered']);
        });
    }
};