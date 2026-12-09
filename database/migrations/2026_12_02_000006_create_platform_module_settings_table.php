<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Platform-wide module availability, controlled by the Super Admin. One row;
 * `disabled_modules` lists the module keys that are switched off for every customer.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('platform_module_settings')) {
            Schema::create('platform_module_settings', function (Blueprint $table) {
                $table->id();
                $table->json('disabled_modules')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_module_settings');
    }
};
