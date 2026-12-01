<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pipeline_stage_id')->constrained()->restrictOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // Basic Info
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();

            // Source
            $table->enum('source', [
                'meta_ad',
                'facebook_ad',
                'instagram_ad',
                'entry_popup',
                'exit_popup',
                'floating_widget',
                'lead_form',
                'manual',
                'import',
                'api',
                'other'
            ])->default('manual');
            $table->string('source_campaign')->nullable();
            $table->string('source_adset')->nullable();
            $table->string('source_ad')->nullable();
            $table->string('source_form_name')->nullable();
            $table->string('source_page_id')->nullable();

            // Status & Priority
            $table->enum('priority', ['hot', 'warm', 'cold', 'normal'])->default('normal');
            $table->decimal('deal_value', 12, 2)->nullable();
            $table->string('currency')->default('INR');

            // Meta specific
            $table->string('meta_lead_id')->nullable()->unique();

            // Form / Widget reference
            $table->foreignId('form_id')->nullable()->constrained('lead_forms')->nullOnDelete();
            $table->foreignId('widget_id')->nullable()->constrained('widgets')->nullOnDelete();

            // Additional data
            $table->json('custom_fields')->nullable();
            $table->json('meta_data')->nullable();
            $table->text('notes')->nullable();
            $table->string('lost_reason')->nullable();
            $table->json('tags')->nullable();

            // Tracking
            $table->timestamp('last_contacted_at')->nullable();
            $table->timestamp('next_follow_up_at')->nullable();
            $table->boolean('is_archived')->default(false);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'pipeline_stage_id']);
            $table->index(['organization_id', 'source']);
            $table->index(['organization_id', 'assigned_to']);
            $table->index(['organization_id', 'created_at']);
            $table->index('phone');
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};