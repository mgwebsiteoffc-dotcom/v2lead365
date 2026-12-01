<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reuse the existing payments ledger (razorpay_order_id / payment_id /
        // signature / status / razorpay_data are already exactly what a wallet
        // recharge attempt needs to record) rather than duplicating those
        // columns onto wallet_transactions.
        DB::statement("ALTER TABLE payments MODIFY type ENUM('subscription', 'one_time', 'addon', 'wallet_recharge') NOT NULL DEFAULT 'subscription'");

        if (Schema::hasTable('payments') && !Schema::hasColumn('payments', 'wallet_transaction_id')) {
            Schema::table('payments', function ($table) {
                $table->foreignId('wallet_transaction_id')->nullable()->after('subscription_id')->constrained('wallet_transactions')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('payments', function ($table) {
            $table->dropConstrainedForeignId('wallet_transaction_id');
        });

        DB::statement("ALTER TABLE payments MODIFY type ENUM('subscription', 'one_time', 'addon') NOT NULL DEFAULT 'subscription'");
    }
};
