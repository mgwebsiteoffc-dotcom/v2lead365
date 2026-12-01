<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meta_integrations', function (Blueprint $table) {
            $table->json('selected_form_ids')->nullable()->after('subscribed_forms');
            $table->json('available_forms')->nullable()->after('selected_form_ids');
            $table->json('ad_accounts')->nullable()->after('ad_account_id');
            $table->string('selected_ad_account_id')->nullable()->after('ad_accounts');
            $table->integer('total_leads_synced')->default(0)->after('last_sync_at');
            $table->timestamp('last_full_sync_at')->nullable()->after('total_leads_synced');
        });

        // Track sync history
        Schema::create('meta_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meta_integration_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['manual', 'webhook', 'scheduled', 'date_range']);
            $table->integer('leads_fetched')->default(0);
            $table->integer('leads_created')->default(0);
            $table->integer('leads_updated')->default(0);
            $table->integer('leads_skipped')->default(0);
            $table->timestamp('date_from')->nullable();
            $table->timestamp('date_to')->nullable();
            $table->json('form_ids')->nullable();
            $table->enum('status', ['pending', 'running', 'completed', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->integer('duration_seconds')->default(0);
            $table->timestamps();

            $table->index(['organization_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_sync_logs');

        Schema::table('meta_integrations', function (Blueprint $table) {
            $table->dropColumn([
                'selected_form_ids', 'available_forms', 'ad_accounts',
                'selected_ad_account_id', 'total_leads_synced', 'last_full_sync_at'
            ]);
        });
    }
};