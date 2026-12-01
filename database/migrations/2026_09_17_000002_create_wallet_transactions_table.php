<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            // debit: money held/removed from the wallet. credit: money added
            // (manual top-up or a refund/release of a debit hold).
            $table->enum('type', ['debit', 'credit']);
            // pending: a debit hold awaiting delivery confirmation.
            // completed: settled (delivered debit, or any credit).
            // failed: the hold was released back because the message did not deliver.
            $table->enum('status', ['pending', 'completed', 'failed'])->default('completed');
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_after', 12, 2)->nullable();
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description')->nullable();
            $table->json('meta')->nullable();
            // No FK: manual adjustments are made by a super admin (separate
            // 'super_admins' table), automated ones have no actor at all.
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
