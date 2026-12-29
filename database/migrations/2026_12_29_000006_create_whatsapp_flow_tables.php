<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_flow_templates')) {
            Schema::create('whatsapp_flow_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('industry')->nullable();
                $table->string('description')->nullable();
                // Compiled Meta Flow JSON (version 3.0 screens) — ready to send to the Graph API.
                $table->json('screens');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('whatsapp_flows')) {
            Schema::create('whatsapp_flows', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('whatsapp_account_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('flow_id_meta')->nullable();
                $table->string('flow_token')->nullable()->unique();
                $table->json('screens')->nullable();
                $table->json('builder_data')->nullable();
                $table->boolean('is_editable_in_builder')->default(true);
                $table->text('builder_warning')->nullable();
                $table->timestamp('last_synced_from_meta_at')->nullable();
                $table->string('status')->default('draft'); // draft | published | deprecated
                $table->timestamps();

                $table->index(['user_id', 'status']);
            });
        }

        if (! Schema::hasTable('whatsapp_flow_responses')) {
            Schema::create('whatsapp_flow_responses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('whatsapp_flow_id')->constrained()->cascadeOnDelete();
                $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
                $table->json('response_data');
                $table->timestamps();

                $table->index('contact_id');
            });
        }

        // Starter library (idempotent — updateOrCreate by slug).
        if (class_exists(\App\Support\WhatsappFlowTemplateLibrary::class)) {
            \App\Support\WhatsappFlowTemplateLibrary::seed();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_flow_responses');
        Schema::dropIfExists('whatsapp_flows');
        Schema::dropIfExists('whatsapp_flow_templates');
    }
};
