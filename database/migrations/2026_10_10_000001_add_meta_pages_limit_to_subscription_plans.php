<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            // How many Facebook Pages an organization on this plan may keep connected (-1 = unlimited).
            // Default 1 matches the previous single-page behaviour.
            $table->integer('meta_pages_limit')->default(1)->after('widgets_limit');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn('meta_pages_limit');
        });
    }
};
