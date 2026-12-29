<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Core messaging tables (contacts, message_templates, conversations, messages)
 * were historically created outside the migration set. Databases built from
 * migrations alone never had them, so any later foreign key to them failed
 * ("Failed to open the referenced table 'conversations'"). Create each one only
 * when it is missing; an existing table is left untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('contacts')) {
            Schema::create('contacts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('phone', 32);
                $table->string('name')->nullable();
                $table->string('email')->nullable();
                $table->string('country_code', 8)->nullable();
                $table->string('status', 32)->default('active');
                $table->string('source', 64)->nullable();
                $table->json('custom_attributes')->nullable();
                $table->timestamp('last_message_at')->nullable();
                $table->timestamp('opted_in_at')->nullable();
                $table->timestamp('opted_out_at')->nullable();
                $table->softDeletes(); // Contact uses SoftDeletes
                $table->timestamps();

                $table->index(['user_id', 'phone']);
            });
        }

        if (! Schema::hasTable('message_templates')) {
            Schema::create('message_templates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('whatsapp_account_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name');
                $table->string('template_id_meta', 128)->nullable();
                $table->string('category', 64)->nullable();
                $table->string('language', 16)->default('en');
                $table->string('status', 32)->default('pending');
                $table->json('header')->nullable();
                $table->text('body')->nullable();
                $table->text('footer')->nullable();
                $table->json('buttons')->nullable();
                $table->json('variables')->nullable();
                $table->string('rejection_reason')->nullable();
                $table->string('template_type', 32)->default('text');
                $table->json('cards')->nullable();
                $table->softDeletes(); // MessageTemplate uses SoftDeletes
                $table->timestamps();

                $table->index(['user_id', 'name']);
            });
        }

        if (! Schema::hasTable('conversations')) {
            Schema::create('conversations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
                $table->foreignId('whatsapp_account_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('assigned_agent_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 32)->default('open'); // open | resolved | closed
                $table->string('priority', 32)->default('medium'); // low | medium | high
                $table->text('last_message')->nullable();
                $table->timestamp('last_message_at')->nullable();
                $table->unsignedInteger('unread_count')->default(0);
                $table->boolean('is_bot_active')->default(true);
                $table->timestamp('bot_paused_until')->nullable();
                $table->boolean('ai_agent_enabled')->default(false);
                $table->string('current_handler', 32)->nullable(); // bot | human
                $table->json('metadata')->nullable();
                $table->timestamp('taken_over_at')->nullable();
                $table->foreignId('taken_over_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['user_id', 'last_message_at']);
                $table->index('contact_id');
            });
        }

        if (! Schema::hasTable('messages')) {
            Schema::create('messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
                $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('whatsapp_account_id')->nullable()->constrained()->nullOnDelete();
                $table->unsignedBigInteger('campaign_id')->nullable();
                $table->foreignId('template_id')->nullable()->constrained('message_templates')->nullOnDelete();
                $table->string('direction', 16); // inbound | outbound
                $table->string('type', 32)->default('text');
                $table->longText('content')->nullable();
                $table->json('media')->nullable();
                $table->json('template_data')->nullable();
                $table->json('interactive_data')->nullable();
                $table->json('location_data')->nullable();
                $table->string('wamid', 128)->nullable();
                $table->json('meta_resp')->nullable();
                $table->string('status', 32)->default('queued'); // queued | sent | delivered | read | failed
                $table->string('error_code', 64)->nullable();
                $table->string('error_message')->nullable();
                $table->decimal('cost', 10, 4)->default(0);
                $table->string('message_category', 32)->nullable(); // utility | marketing | service | authentication
                $table->boolean('is_bot_response')->default(false);
                $table->string('sent_by', 120)->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamp('failed_at')->nullable();
                $table->timestamps();

                $table->index(['conversation_id', 'created_at']);
                $table->index('wamid');
                $table->index(['user_id', 'direction']);
            });
        }
    }

    public function down(): void
    {
        // Intentionally a no-op: on most databases these tables pre-date this
        // migration and hold live WhatsApp history.
    }
};
