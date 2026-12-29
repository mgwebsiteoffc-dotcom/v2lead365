<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('followup_sequences')) {
            Schema::create('followup_sequences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
                $table->string('slug', 64); // preset key, unique per organisation
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('trigger', 40); // lead_created | booking_no_show | call_no_answer | manual
                $table->boolean('is_active')->default(true);
                $table->boolean('stop_on_reply')->default(true);
                $table->string('working_start', 5)->default('09:00');
                $table->string('working_end', 5)->default('21:00');
                $table->unsignedInteger('jitter_minutes')->default(15);
                $table->json('target')->nullable(); // e.g. {"min_age_days":30,"batch":500}
                $table->unsignedInteger('enrolled_count')->default(0);
                $table->unsignedInteger('replied_count')->default(0);
                $table->unsignedInteger('stopped_count')->default(0);
                $table->timestamp('last_enrolled_at')->nullable();
                $table->timestamps();

                $table->unique(['organization_id', 'slug']);
            });
        }

        if (! Schema::hasTable('followup_sequence_steps')) {
            Schema::create('followup_sequence_steps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('followup_sequence_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('position')->default(0);
                $table->unsignedInteger('offset_minutes')->default(0); // minutes after enrolment
                $table->string('kind', 32)->default('custom'); // intro | nudge | proof | breakup | checkin | slots | close | custom
                $table->string('label', 80)->nullable(); // "D1 Nudge 1"
                $table->text('message');
                $table->boolean('ai_reword')->default(false); // rotate phrasing so every send differs
                $table->json('options')->nullable(); // ["Book Visit","Send Price"] → "Reply 1 …, 2 …"
                $table->string('template_name', 191)->nullable(); // approved template for sends outside the 24h window
                $table->boolean('create_follow_up')->default(false); // rep task after this step
                $table->timestamps();

                $table->index(['followup_sequence_id', 'position']);
            });
        }

        if (! Schema::hasTable('followup_sequence_enrollments')) {
            Schema::create('followup_sequence_enrollments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('followup_sequence_id')->constrained()->cascadeOnDelete();
                $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
                $table->string('status', 20)->default('active'); // active | completed | replied | opted_out | stopped
                $table->timestamp('enrolled_at');
                $table->timestamp('next_step_at')->nullable();
                $table->unsignedInteger('next_step_position')->default(0);
                $table->unsignedInteger('steps_sent')->default(0);
                $table->timestamp('last_step_at')->nullable();
                $table->string('stopped_reason')->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->index(['followup_sequence_id', 'status']);
                $table->index(['lead_id', 'status']);
                $table->index(['status', 'next_step_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('followup_sequence_enrollments');
        Schema::dropIfExists('followup_sequence_steps');
        Schema::dropIfExists('followup_sequences');
    }
};
