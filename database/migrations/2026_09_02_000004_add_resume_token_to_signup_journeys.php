<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('signup_journeys', function (Blueprint $table) {
            $table->string('resume_token', 64)->nullable()->unique()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('signup_journeys', function (Blueprint $table) {
            $table->dropUnique(['resume_token']);
            $table->dropColumn('resume_token');
        });
    }
};
