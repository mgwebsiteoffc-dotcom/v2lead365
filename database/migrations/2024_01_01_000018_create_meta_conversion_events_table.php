<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meta_conversion_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_name');
            $table->string('event_id')->unique();
            $table->string('pixel_id')->nullable();
            $table->string('dataset_id')->nullable();
            $table->json('user_data')->nullable();
            $table->json('custom_data')->nullable();
            $table->string('event_source_url')->nullable();
            $table->enum('action_source', [
                'website',
                'app',
                'phone_call',
                'chat',
                'email',
                'other',
                'system_generated',
            ])->default('system_generated');
            $table->decimal('value', 12, 2)->nullable();
            $table->string('currency', 3)->default('INR');
            $table->enum('status', ['pending', 'sent', 'failed', 'skipped'])->default('pending');
            $table->json('meta_response')->nullable();
            $table->text('error_message')->nullable();
            $table->integer('retry_count')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('event_time')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'event_name', 'status']);
            $table->index(['lead_id', 'event_name']);
            $table->index(['organization_id', 'created_at']);
            $table->index('status');
        });

        Schema::create('meta_pixel_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meta_integration_id')->nullable()->constrained()->nullOnDelete();
            $table->string('pixel_id')->nullable();
            $table->string('dataset_id')->nullable();
            $table->text('access_token')->nullable();
            $table->string('test_event_code')->nullable();
            $table->boolean('capi_enabled')->default(false);
            $table->boolean('dedup_enabled')->default(true);
            $table->json('event_mapping')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->unique('organization_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_pixel_settings');
        Schema::dropIfExists('meta_conversion_events');
    }
};