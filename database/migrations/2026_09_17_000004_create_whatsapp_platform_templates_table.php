<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_platform_templates', function (Blueprint $table) {
            $table->id();
            $table->string('template_name');
            $table->string('label')->nullable();
            $table->string('category')->nullable();
            $table->string('language')->nullable();
            $table->text('body')->nullable();
            $table->text('header')->nullable();
            $table->text('footer')->nullable();
            $table->unsignedTinyInteger('variable_count')->default(0);
            // Only templates the super admin marks enabled show up in the
            // organization automation builder's template picker.
            $table->boolean('is_enabled')->default(false);
            $table->integer('sort_order')->default(0);
            $table->json('raw')->nullable();
            $table->timestamps();

            $table->unique('template_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_platform_templates');
    }
};
