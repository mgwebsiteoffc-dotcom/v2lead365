<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            // Paid trial offered on the website signup (only one plan runs the trial at a time)
            $table->boolean('trial_enabled')->default(false)->after('is_active');
            $table->decimal('trial_price', 10, 2)->nullable()->after('trial_enabled');
            $table->unsignedSmallInteger('trial_days')->nullable()->after('trial_price');
        });

        // Keep today's behaviour: Pro, ₹99, 30 days
        DB::table('subscription_plans')->where('plan_key', 'pro')->update([
            'trial_enabled' => true,
            'trial_price' => 99,
            'trial_days' => 30,
        ]);
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn(['trial_enabled', 'trial_price', 'trial_days']);
        });
    }
};
