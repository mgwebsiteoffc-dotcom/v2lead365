<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Ads Doctor & Cost Saver (prototype V2): junk shield columns on leads,
 * anti-waste / retargeting audiences, sync-health state and weekly reports. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (! Schema::hasColumn('leads', 'is_junk')) {
                $table->boolean('is_junk')->default(false)->after('priority');
            }
            if (! Schema::hasColumn('leads', 'junk_reason')) {
                $table->string('junk_reason')->nullable()->after('is_junk');
            }
            if (! Schema::hasColumn('leads', 'duplicate_of_lead_id')) {
                $table->foreignId('duplicate_of_lead_id')->nullable()->constrained('leads')->nullOnDelete()->after('junk_reason');
            }
            if (! Schema::hasColumn('leads', 'nurture_only')) {
                $table->boolean('nurture_only')->default(false)->after('duplicate_of_lead_id');
            }
        });

        if (! Schema::hasTable('ads_doctor_settings')) {
            Schema::create('ads_doctor_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $table->json('service_areas')->nullable();           // cities / pin-code prefixes the business serves
                $table->boolean('block_test_numbers')->default(true);
                $table->unsignedSmallInteger('velocity_limit')->default(3); // same phone within 24h
                $table->boolean('anti_waste_enabled')->default(true);
                $table->json('health')->nullable();                   // last sync-health check
                $table->timestamp('health_checked_at')->nullable();
                $table->timestamp('last_audience_sync_at')->nullable();
                $table->json('audience_sync_log')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('retargeting_audiences')) {
            Schema::create('retargeting_audiences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('key');                                // pricing_viewers, brochure_clickers, ...
                $table->string('name');
                $table->string('description')->nullable();
                $table->unsignedSmallInteger('window_days')->default(30);
                $table->string('meta_audience_id')->nullable();
                $table->unsignedInteger('size')->default(0);
                $table->unsignedInteger('est_cpl')->nullable();
                $table->boolean('enabled')->default(true);
                $table->timestamp('last_synced_at')->nullable();
                $table->timestamps();
                $table->unique(['user_id', 'key']);
            });
        }

        if (! Schema::hasTable('ads_doctor_reports')) {
            Schema::create('ads_doctor_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->date('week_of');
                $table->json('insights');
                $table->json('applied')->nullable();
                $table->boolean('sent')->default(false);
                $table->timestamps();
                $table->unique(['user_id', 'week_of']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ads_doctor_reports');
        Schema::dropIfExists('retargeting_audiences');
        Schema::dropIfExists('ads_doctor_settings');
        Schema::table('leads', function (Blueprint $table) {
            if (Schema::hasColumn('leads', 'duplicate_of_lead_id')) {
                $table->dropConstrainedForeignId('duplicate_of_lead_id');
            }
            foreach (['nurture_only', 'junk_reason', 'is_junk'] as $column) {
                if (Schema::hasColumn('leads', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
