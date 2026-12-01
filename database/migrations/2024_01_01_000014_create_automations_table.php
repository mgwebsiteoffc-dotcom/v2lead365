<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->enum('trigger_type', [
                'lead_created',
                'lead_stage_changed',
                'lead_assigned',
                'lead_priority_changed',
                'follow_up_due',
                'no_contact_x_hours',
                'form_submitted',
                'meta_lead_received',
            ]);
            $table->json('trigger_conditions')->nullable();
            $table->json('actions');
            $table->integer('executions_count')->default(0);
            $table->timestamp('last_executed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'is_active', 'trigger_type']);
        });

        Schema::create('automation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('automation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['success', 'failed', 'skipped'])->default('success');
            $table->json('actions_executed')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['automation_id', 'created_at']);
            $table->index(['organization_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_logs');
        Schema::dropIfExists('automations');
    }
};