<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meta_integrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('page_id')->nullable();
            $table->string('page_name')->nullable();
            $table->string('ad_account_id')->nullable();
            $table->text('access_token');
            $table->text('page_access_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->json('subscribed_forms')->nullable();
            $table->json('subscribed_pages')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'is_active']);
            $table->index('page_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meta_integrations');
    }
};