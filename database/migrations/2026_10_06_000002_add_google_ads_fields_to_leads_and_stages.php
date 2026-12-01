<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->string('google_lead_id')->nullable()->unique()->after('meta_lead_id');
            $table->string('gclid', 255)->nullable()->index()->after('fbc');
        });

        Schema::table('pipeline_stages', function (Blueprint $table) {
            $table->string('google_conversion_action')->nullable()->after('meta_event_enabled');
            $table->string('google_conversion_name')->nullable()->after('google_conversion_action');
            $table->decimal('google_value_multiplier', 5, 2)->default(1)->after('google_conversion_name');
            $table->boolean('google_event_enabled')->default(false)->after('google_value_multiplier');
        });

        DB::statement("ALTER TABLE leads MODIFY source ENUM(
            'meta_ad','facebook_ad','instagram_ad',
            'entry_popup','exit_popup','floating_widget','lead_form',
            'manual','import','api','other','google_ad'
        ) NOT NULL DEFAULT 'manual'");

        DB::statement("ALTER TABLE activities MODIFY type ENUM(
            'note','call','whatsapp','email','meeting','status_change','assignment',
            'auto_notification','meta_lead_captured','form_captured',
            'widget_captured','follow_up_scheduled','follow_up_done','file_uploaded',
            'google_lead_captured'
        ) NOT NULL DEFAULT 'note'");
    }

    public function down(): void
    {
        DB::table('leads')->where('source', 'google_ad')->update(['source' => 'other']);
        DB::table('activities')->where('type', 'google_lead_captured')->update(['type' => 'note']);

        DB::statement("ALTER TABLE leads MODIFY source ENUM(
            'meta_ad','facebook_ad','instagram_ad',
            'entry_popup','exit_popup','floating_widget','lead_form',
            'manual','import','api','other'
        ) NOT NULL DEFAULT 'manual'");

        DB::statement("ALTER TABLE activities MODIFY type ENUM(
            'note','call','whatsapp','email','meeting','status_change','assignment',
            'auto_notification','meta_lead_captured','form_captured',
            'widget_captured','follow_up_scheduled','follow_up_done','file_uploaded'
        ) NOT NULL DEFAULT 'note'");

        Schema::table('pipeline_stages', function (Blueprint $table) {
            $table->dropColumn(['google_conversion_action', 'google_conversion_name', 'google_value_multiplier', 'google_event_enabled']);
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->dropUnique(['google_lead_id']);
            $table->dropIndex(['gclid']);
            $table->dropColumn(['google_lead_id', 'gclid']);
        });
    }
};
