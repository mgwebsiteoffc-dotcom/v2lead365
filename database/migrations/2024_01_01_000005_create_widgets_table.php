<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('widgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('type', [
                'entry_popup',
                'exit_popup',
                'floating_button',
                'slide_in_bar',
            ])->default('entry_popup');
            $table->json('config');
            $table->string('embed_key')->unique();
            $table->boolean('is_active')->default(true);
            $table->integer('impressions')->default(0);
            $table->integer('conversions')->default(0);
            $table->json('trigger_settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['organization_id', 'is_active']);
            $table->index('embed_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('widgets');
    }
};