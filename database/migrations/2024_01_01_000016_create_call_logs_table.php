<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('call_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('call_sid')->nullable()->unique();
            $table->string('from_number')->nullable();
            $table->string('to_number')->nullable();
            $table->enum('direction', ['inbound', 'outbound'])->default('outbound');
            $table->enum('status', [
                'initiated',
                'ringing',
                'in_progress',
                'completed',
                'failed',
                'busy',
                'no_answer',
                'canceled',
            ])->default('initiated');
            $table->integer('duration')->default(0)->comment('seconds');
            $table->string('recording_url')->nullable();
            $table->string('recording_sid')->nullable();
            $table->text('notes')->nullable();
            $table->json('provider_data')->nullable();
            $table->enum('provider', ['twilio', 'exotel', 'knowlarity', 'mcube', 'manual'])->default('manual');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'lead_id']);
            $table->index(['organization_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index('from_number');
            $table->index('to_number');
        });

        Schema::create('call_tracking_numbers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('tracking_number');
            $table->string('forward_to_number');
            $table->string('label')->nullable();
            $table->string('source_tag')->nullable();
            $table->string('provider')->default('manual');
            $table->boolean('is_active')->default(true);
            $table->integer('total_calls')->default(0);
            $table->timestamps();

            $table->index(['organization_id', 'is_active']);
            $table->index('tracking_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_tracking_numbers');
        Schema::dropIfExists('call_logs');
    }
};