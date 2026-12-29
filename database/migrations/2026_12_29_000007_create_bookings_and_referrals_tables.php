<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('leads', 'referred_by_lead_id')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->foreignId('referred_by_lead_id')->nullable()->after('organization_id')
                    ->constrained('leads')->nullOnDelete();
                $table->index('referred_by_lead_id');
            });
        }

        if (! Schema::hasTable('booking_settings')) {
            Schema::create('booking_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
                $table->unsignedInteger('slot_minutes')->default(30);
                $table->string('daily_start', 5)->default('10:00');
                $table->string('daily_end', 5)->default('18:00');
                $table->unsignedInteger('days_ahead')->default(14);
                $table->json('weekly_off')->nullable(); // e.g. ["Sunday"]
                $table->unsignedInteger('buffer_minutes')->default(0);
                $table->json('reminders')->nullable(); // e.g. ["-24h","-2h"]
                $table->text('confirmation_message')->nullable();
                $table->text('reminder_message')->nullable();
                $table->string('reminder_template', 191)->nullable(); // approved WhatsApp template name for reminders outside the 24h window
                $table->foreignId('paid_stage_id')->nullable()->constrained('pipeline_stages')->nullOnDelete(); // stage to move the lead to when the token is paid
                $table->boolean('allow_reschedule')->default(true);
                $table->decimal('token_amount', 12, 2)->default(0); // 0 = no payment needed
                $table->string('currency', 8)->default('INR');
                $table->string('timezone', 64)->default('Asia/Kolkata');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('bookings')) {
            Schema::create('bookings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
                $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // rep / owner
                $table->foreignId('whatsapp_account_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name');
                $table->string('phone', 32);
                $table->string('source', 32)->default('manual'); // whatsapp_flow | whatsapp_chat | manual | website | referral
                $table->dateTime('slot_at');
                $table->unsignedInteger('duration_minutes')->default(30);
                $table->string('status', 32)->default('scheduled')->index(); // scheduled | confirmed | completed | cancelled | no_show
                $table->foreignId('rescheduled_to_booking_id')->nullable()->constrained('bookings')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->json('meta')->nullable();
                $table->json('reminders_sent')->nullable(); // ["-24h" => "2026-12-28 11:00:00"]
                $table->string('payment_link_id', 64)->nullable();
                $table->string('payment_status', 16)->default('none'); // none | pending | paid | failed | expired
                $table->decimal('payment_amount', 12, 2)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->unsignedInteger('payment_reminders_sent')->default(0);
                $table->timestamp('next_payment_reminder_at')->nullable();
                $table->string('cancelled_reason')->nullable();
                $table->timestamps();

                $table->index(['organization_id', 'slot_at']);
                $table->index('lead_id');
            });
        }

        if (! Schema::hasTable('referrals')) {
            Schema::create('referrals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
                $table->foreignId('lead_id')->constrained()->cascadeOnDelete(); // the won customer who refers
                $table->string('code', 32)->unique();
                $table->string('link', 500)->nullable();
                $table->unsignedInteger('clicks')->default(0);
                $table->unsignedInteger('leads_count')->default(0);
                $table->decimal('reward_amount', 12, 2)->nullable();
                $table->timestamps();

                $table->index(['organization_id', 'lead_id']);
            });
        }

        // Lead source enum: add "referral" (MySQL enum is maintained by ALTER like earlier sources).
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE leads MODIFY source ENUM(
                'meta_ad','facebook_ad','instagram_ad',
                'entry_popup','exit_popup','floating_widget','lead_form',
                'manual','import','api','other','google_ad','magicbricks','justdial','whatsapp','referral'
            ) NOT NULL DEFAULT 'manual'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('booking_settings');

        if (Schema::hasColumn('leads', 'referred_by_lead_id')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->dropConstrainedForeignId('referred_by_lead_id');
            });
        }

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::table('leads')->where('source', 'referral')->update(['source' => 'other']);
            DB::statement("ALTER TABLE leads MODIFY source ENUM(
                'meta_ad','facebook_ad','instagram_ad',
                'entry_popup','exit_popup','floating_widget','lead_form',
                'manual','import','api','other','google_ad','magicbricks','justdial','whatsapp'
            ) NOT NULL DEFAULT 'manual'");
        }
    }
};
