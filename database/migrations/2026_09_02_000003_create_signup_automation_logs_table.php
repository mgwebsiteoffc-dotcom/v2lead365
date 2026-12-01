<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signup_automation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('signup_automation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('signup_journey_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone')->nullable();
            $table->string('template_name')->nullable();

            // sent | failed | skipped
            $table->string('status')->default('sent');
            $table->json('response')->nullable();

            $table->timestamp('created_at')->nullable();

            $table->index(['signup_automation_id', 'signup_journey_id'], 'sa_logs_auto_journey_idx');
            $table->index(['signup_automation_id', 'organization_id'], 'sa_logs_auto_org_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signup_automation_logs');
    }
};
