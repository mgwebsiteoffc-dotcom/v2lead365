<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('call_intelligence_settings')) {
            Schema::create('call_intelligence_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('organization_id')->unique()->constrained()->cascadeOnDelete();
                $table->boolean('auto_process')->default(true); // analyse new recordings as calls complete
                $table->string('language', 16)->default('auto'); // auto | en | hi | hi-en …
                $table->boolean('create_follow_ups')->default(true); // next action → rep task
                $table->json('keywords')->nullable(); // competitor names / phrases to flag
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('call_transcripts')) {
            Schema::create('call_transcripts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('call_log_id')->unique()->constrained()->cascadeOnDelete();
                $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
                $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
                $table->string('status', 20)->default('pending'); // pending | transcribing | summarizing | done | failed | no_recording
                $table->longText('transcript')->nullable();
                $table->string('language', 16)->nullable();
                $table->string('model', 64)->nullable();
                $table->json('summary')->nullable(); // ai_summary, sentiment, interest_level, score, commitments, objections, next_action
                $table->string('sentiment', 16)->nullable();
                $table->unsignedTinyInteger('score')->nullable();
                $table->unsignedInteger('prompt_tokens')->default(0);
                $table->unsignedInteger('completion_tokens')->default(0);
                $table->decimal('cost', 10, 4)->default(0);
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->string('error')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();

                $table->index(['organization_id', 'status']);
                $table->index('lead_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('call_transcripts');
        Schema::dropIfExists('call_intelligence_settings');
    }
};
