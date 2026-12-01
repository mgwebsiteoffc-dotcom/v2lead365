<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aisensy_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('aisensy_settings', 'project_id')) {
                $table->string('project_id')->nullable()->after('api_key');
            }
        });
    }

    public function down(): void
    {
        Schema::table('aisensy_settings', function (Blueprint $table) {
            if (Schema::hasColumn('aisensy_settings', 'project_id')) {
                $table->dropColumn('project_id');
            }
        });
    }
};
