<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aisensy_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->text('api_key')->nullable();
            // AiSensy Project ID — copied from the project URL on app.aisensy.com
            // (…/project/<project_id>/…). Required by the Project APIs.
            $table->string('project_id')->nullable();
            $table->string('default_campaign')->nullable();
            // Cache of the org's Live API Campaign names, refreshed from
            // GET /project/{project_id}/campaign/api so the pickers stay in sync.
            $table->json('campaigns')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_tested_at')->nullable();
            $table->boolean('last_test_success')->nullable();
            $table->timestamps();

            $table->unique('organization_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aisensy_settings');
    }
};
