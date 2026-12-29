<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AI wallet: businesses top up an AI balance (Razorpay) and every AI usage —
 * drafts, replies, qualification, call analysis, knowledge indexing, creative —
 * is deducted from it. Every movement is a permanent ai_wallet_transactions row.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_wallets')) {
            Schema::create('ai_wallets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->unique();
                $table->decimal('balance', 12, 2)->default(0);
                $table->string('currency', 8)->default('INR');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('ai_wallet_transactions')) {
            Schema::create('ai_wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id');
                $table->unsignedBigInteger('user_id')->nullable(); // who triggered it
                $table->string('type', 20); // recharge | debit | refund | adjustment | bonus
                $table->string('status', 20)->default('completed'); // completed | failed
                $table->decimal('amount', 12, 2);
                $table->decimal('balance_after', 12, 2);
                $table->string('feature', 40)->nullable(); // hot_lead_draft, ai_reply, call_intelligence …
                $table->string('provider', 20)->nullable(); // gemini | openrouter | openai
                $table->string('model', 80)->nullable();
                $table->unsignedInteger('prompt_tokens')->default(0);
                $table->unsignedInteger('completion_tokens')->default(0);
                $table->string('reference_type', 60)->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->string('payment_id', 64)->nullable(); // Razorpay payment id for recharges
                $table->text('description')->nullable();
                $table->json('meta')->nullable();
                $table->unsignedBigInteger('created_by')->nullable(); // super admin for manual adjustments
                $table->timestamps();

                $table->index(['organization_id', 'created_at']);
                $table->index('payment_id');
                $table->index(['reference_type', 'reference_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_wallet_transactions');
        Schema::dropIfExists('ai_wallets');
    }
};
