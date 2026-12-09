<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Which modules a member keeps on their dashboard (null = every module they can access). */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'dashboard_modules')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('dashboard_modules')->nullable()->after('module_access');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'dashboard_modules')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('dashboard_modules');
            });
        }
    }
};
