<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_automation_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('automation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('automation_log_id')->nullable()->constrained('automation_logs')->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('platform_template_id')->nullable()->constrained('whatsapp_platform_templates')->nullOnDelete();
            $table->string('template_name');
            $table->string('phone', 20);
            $table->json('variables')->nullable();
            $table->string('whatify_message_id')->nullable();
            $table->json('whatify_response')->nullable();
            // queued: send call not yet made. sent: accepted by Whatify, awaiting
            // delivery confirmation. delivered/failed: final states from the
            // delivery webhook (or the stale-hold sweep if none ever arrives).
            $table->enum('status', ['queued', 'sent', 'delivered', 'failed'])->default('queued');
            $table->decimal('price', 8, 2)->default(0);
            $table->foreignId('wallet_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();

            $table->index('whatify_message_id');
            $table->index(['organization_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_automation_messages');
    }
};
