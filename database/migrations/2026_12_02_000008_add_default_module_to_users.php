<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* The module that opens first for a member (null = the first module on the dashboard). */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'default_module')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('default_module', 64)->nullable()->after('dashboard_modules');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'default_module')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('default_module');
            });
        }
    }
};
