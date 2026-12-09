<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Hiring: remember which team member a hired candidate became (Add to staff). Additive only. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('candidates') && !Schema::hasColumn('candidates', 'staff_user_id')) {
            Schema::table('candidates', function (Blueprint $table) {
                $table->unsignedBigInteger('staff_user_id')->nullable()->index()->after('rating');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('candidates') && Schema::hasColumn('candidates', 'staff_user_id')) {
            Schema::table('candidates', function (Blueprint $table) {
                $table->dropColumn('staff_user_id');
            });
        }
    }
};
