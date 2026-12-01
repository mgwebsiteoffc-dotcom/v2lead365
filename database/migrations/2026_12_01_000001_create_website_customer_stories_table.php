<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_customer_stories', function (Blueprint $table) {
            $table->id();
            $table->string('client_name', 120);
            $table->string('company', 160);
            $table->string('role', 120)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('industry', 100)->nullable();
            $table->text('quote')->nullable();
            $table->string('metric', 160)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('video_url', 500)->nullable();
            $table->string('video_caption', 180)->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamps();

            $table->index(['is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_customer_stories');
    }
};
