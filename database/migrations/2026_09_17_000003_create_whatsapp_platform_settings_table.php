<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_platform_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('price_per_message', 8, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('webhook_secret', 64)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_platform_settings');
    }
};
