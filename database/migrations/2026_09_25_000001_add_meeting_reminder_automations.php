<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Widen the trigger_type enum with one new time-based trigger: fires
        // once per meeting, before/on/after the day it's scheduled, at a
        // time the org chooses. Who it messages (the client, the lead's
        // assigned agent, a specific person, or a broadcast to a role) is
        // configured on its "Send WhatsApp" action — the same recipient
        // picker every other automation already uses.
        DB::statement("ALTER TABLE automations MODIFY trigger_type ENUM(
            'lead_created',
            'lead_stage_changed',
            'lead_assigned',
            'lead_priority_changed',
            'follow_up_due',
            'no_contact_x_hours',
            'form_submitted',
            'meta_lead_received',
            'meeting_reminder'
        ) NOT NULL");

        Schema::table('follow_ups', function (Blueprint $table) {
            // Marks that the meeting-reminder automation already fired for
            // this meeting (for the offset/time it fired at), so it never
            // sends twice.
            $table->timestamp('reminder_sent_at')->nullable()->after('outcome');
        });
    }

    public function down(): void
    {
        Schema::table('follow_ups', function (Blueprint $table) {
            $table->dropColumn('reminder_sent_at');
        });

        DB::statement("ALTER TABLE automations MODIFY trigger_type ENUM(
            'lead_created',
            'lead_stage_changed',
            'lead_assigned',
            'lead_priority_changed',
            'follow_up_due',
            'no_contact_x_hours',
            'form_submitted',
            'meta_lead_received'
        ) NOT NULL");
    }
};
