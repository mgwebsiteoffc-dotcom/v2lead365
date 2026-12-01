<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Optional per-page Pixel / Dataset override for the Conversions API.
        // No row = the page uses the organization-wide meta_pixel_settings (existing behaviour).
        Schema::create('meta_page_pixels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meta_integration_id')->constrained()->cascadeOnDelete();
            $table->string('pixel_id')->nullable();
            $table->string('dataset_id')->nullable();
            $table->text('access_token')->nullable();
            $table->string('test_event_code')->nullable();
            $table->timestamps();

            $table->unique('meta_integration_id');
            $table->index('organization_id');
        });

        // Resolving a lead's page for CAPI looks leads up by source_page_id.
        Schema::table('leads', function (Blueprint $table) {
            $table->index(['organization_id', 'source_page_id'], 'leads_org_source_page_idx');
        });

        // One row per (organization, page). Only add the constraint when the data allows it,
        // so this migration can never fail on legacy duplicates.
        $duplicates = DB::table('meta_integrations')
            ->select('organization_id', 'page_id')
            ->whereNotNull('page_id')
            ->groupBy('organization_id', 'page_id')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        if ($duplicates === 0) {
            Schema::table('meta_integrations', function (Blueprint $table) {
                $table->unique(['organization_id', 'page_id'], 'meta_integrations_org_page_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::table('meta_integrations', function (Blueprint $table) {
            try {
                $table->dropUnique('meta_integrations_org_page_unique');
            } catch (\Throwable $e) {
                // index was never created (duplicates existed)
            }
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex('leads_org_source_page_idx');
        });

        Schema::dropIfExists('meta_page_pixels');
    }
};
