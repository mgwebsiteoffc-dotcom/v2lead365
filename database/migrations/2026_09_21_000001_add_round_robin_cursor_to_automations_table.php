<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automations', function (Blueprint $table) {
            // Last agent a round-robin assign_lead action handed a lead to.
            $table->unsignedBigInteger('round_robin_last_user_id')->nullable()->after('last_executed_at');
        });
    }

    public function down(): void
    {
        Schema::table('automations', function (Blueprint $table) {
            $table->dropColumn('round_robin_last_user_id');
        });
    }
};
