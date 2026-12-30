<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The payments ledger is shared by plan subscriptions, AI-wallet recharges and
     * marketplace add-on purchases. MySQL stores `type` as an ENUM, so every new
     * payment kind must be added to the column (wallet_recharge alone was never
     * added after the AI wallet shipped — ai_wallet_recharge is included here).
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE payments MODIFY type ENUM('subscription', 'one_time', 'addon', 'wallet_recharge', 'ai_wallet_recharge', 'addon_purchase') NOT NULL DEFAULT 'subscription'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE payments MODIFY type ENUM('subscription', 'one_time', 'addon', 'wallet_recharge') NOT NULL DEFAULT 'subscription'");
    }
};
