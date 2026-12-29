<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Speed-to-Lead & Smart Routing (prototype V2): escalation ladder, smart
 * assignment rules, rep availability and the escalation event log. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('escalation_settings')) {
            Schema::create('escalation_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $table->boolean('enabled')->default(true);
                $table->unsignedSmallInteger('rep_minutes')->default(2);
                $table->unsignedSmallInteger('manager_minutes')->default(5);
                $table->unsignedSmallInteger('owner_minutes')->default(15);
                $table->string('manager_phone')->nullable();
                $table->boolean('owner_auto_reply')->default(true);
                $table->text('owner_auto_reply_text')->nullable();
                $table->boolean('smart_assignment')->default(true);
                $table->boolean('language_match')->default(true);
                $table->boolean('area_routing')->default(true);
                $table->unsignedSmallInteger('workload_limit')->default(3);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('assignment_rules')) {
            Schema::create('assignment_rules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('type'); // language | area
                $table->string('match_value');
                $table->foreignId('rep_user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedSmallInteger('priority')->default(0);
                $table->boolean('enabled')->default(true);
                $table->timestamps();
                $table->index(['user_id', 'type']);
            });
        }

        if (! Schema::hasTable('rep_availability')) {
            Schema::create('rep_availability', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('status')->default('available'); // available | busy | off
                $table->timestamp('until')->nullable();
                $table->string('note')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('escalation_events')) {
            Schema::create('escalation_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // business owner
                $table->foreignId('rep_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedTinyInteger('level')->default(0); // 0 AI replied, 1 rep told, 2 manager told, 3 owner told
                $table->string('status')->default('waiting'); // waiting | resolved | breached
                $table->boolean('simulated')->default(false);
                $table->timestamp('rep_notified_at')->nullable();
                $table->timestamp('manager_notified_at')->nullable();
                $table->timestamp('owner_notified_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->string('resolved_by')->nullable();
                $table->timestamps();
                $table->index(['status', 'created_at']);
                $table->index('lead_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('escalation_events');
        Schema::dropIfExists('rep_availability');
        Schema::dropIfExists('assignment_rules');
        Schema::dropIfExists('escalation_settings');
    }
};
