<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * AI qualification (prototype V3 "AI Agent — Qualification Settings") and
 * intent signals ("Intent Signals — why scores move").
 *
 * The AI agent / knowledge-base tables are created here too when they are
 * missing, because the models for them ship with the app but older
 * installations may not have them yet. Every table is guarded, so this is
 * safe to run on an existing database.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_agents')) {
            Schema::create('ai_agents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('whatsapp_account_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name');
                $table->text('system_prompt')->nullable();
                $table->string('provider')->default('gemini');
                $table->boolean('use_own_key')->default(false);
                $table->string('gemini_model')->nullable();
                $table->text('gemini_api_key')->nullable();
                $table->string('openrouter_model')->nullable();
                $table->text('openrouter_api_key')->nullable();
                $table->float('temperature')->default(0.3);
                $table->string('status')->default('active');
                $table->boolean('fallback_to_human')->default(true);
                $table->json('handoff_keywords')->nullable();
                $table->unsignedInteger('execution_count')->default(0);
                $table->softDeletes(); // AiAgent uses SoftDeletes
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ai_knowledge_sources')) {
            Schema::create('ai_knowledge_sources', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ai_agent_id')->constrained()->cascadeOnDelete();
                $table->string('type'); // pdf | website | faq | text
                $table->string('title');
                $table->longText('content')->nullable();
                $table->string('file_path')->nullable();
                $table->string('source_url')->nullable();
                $table->string('status')->default('pending'); // pending | indexing | ready | failed
                $table->string('error_message')->nullable();
                $table->unsignedInteger('chunk_count')->default(0);
                $table->timestamp('last_indexed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ai_knowledge_chunks')) {
            Schema::create('ai_knowledge_chunks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ai_knowledge_source_id')->constrained()->cascadeOnDelete();
                $table->foreignId('ai_agent_id')->constrained()->cascadeOnDelete();
                $table->longText('content');
                $table->json('embedding')->nullable();
                $table->unsignedInteger('token_count')->default(0);
                $table->unsignedInteger('chunk_index')->default(0);
                $table->timestamps();
                $table->index(['ai_agent_id', 'ai_knowledge_source_id']);
            });
        }

        if (! Schema::hasTable('ai_conversation_logs')) {
            Schema::create('ai_conversation_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ai_agent_id')->constrained()->cascadeOnDelete();
                // Plain indexed columns (no FK): the messaging tables were historically created
                // outside migrations, and a missing referenced table breaks `migrate` (MySQL 1824).
                $table->foreignId('conversation_id')->index();
                $table->foreignId('message_id')->nullable()->index();
                $table->foreignId('reply_message_id')->nullable()->index();
                $table->json('retrieved_chunk_ids')->nullable();
                $table->unsignedInteger('prompt_tokens')->default(0);
                $table->unsignedInteger('completion_tokens')->default(0);
                $table->decimal('cost', 10, 4)->default(0);
                $table->boolean('handed_off')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ai_qualification_settings')) {
            Schema::create('ai_qualification_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $table->foreignId('ai_agent_id')->nullable()->constrained()->nullOnDelete();
                $table->string('language')->default('auto'); // auto | en | hi | hinglish
                $table->string('tone')->default('friendly'); // friendly | professional | sales
                $table->unsignedTinyInteger('hot_threshold')->default(70);
                $table->string('booking_url')->nullable();
                $table->json('handover_phrases')->nullable();
                $table->boolean('trigger_meta_ads')->default(true);
                $table->boolean('trigger_website')->default(true);
                $table->boolean('trigger_whatsapp_ads')->default(true);
                $table->boolean('trigger_imported')->default(false);
                $table->boolean('status')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ai_qualification_questions')) {
            Schema::create('ai_qualification_questions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ai_qualification_setting_id')->constrained()->cascadeOnDelete();
                $table->string('type')->default('choice'); // choice | text | number
                $table->string('question');
                $table->json('options')->nullable();
                $table->unsignedSmallInteger('sort')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('intent_scoring_rules')) {
            Schema::create('intent_scoring_rules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('key');
                $table->string('label');
                $table->smallInteger('points')->default(0);
                $table->boolean('enabled')->default(true);
                $table->timestamps();
                $table->unique(['user_id', 'key']);
            });
        }

        if (! Schema::hasTable('lead_signals')) {
            Schema::create('lead_signals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('key');
                $table->string('label');
                $table->smallInteger('points');
                $table->json('meta')->nullable();
                $table->timestamps();
                $table->index(['lead_id', 'created_at']);
                $table->index('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_signals');
        Schema::dropIfExists('intent_scoring_rules');
        Schema::dropIfExists('ai_qualification_questions');
        Schema::dropIfExists('ai_qualification_settings');
        // The shared AI tables are left in place: other modules use them.
    }
};
