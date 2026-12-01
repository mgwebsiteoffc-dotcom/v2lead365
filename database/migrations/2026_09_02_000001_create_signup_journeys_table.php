<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('signup_journeys', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('phone')->index();
            $table->string('email')->nullable();
            $table->string('business_name')->nullable();
            $table->string('industry')->nullable();

            // started | payment_pending | completed | abandoned
            $table->string('status')->default('started')->index();

            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();

            $table->timestamp('started_at')->nullable();
            $table->timestamp('payment_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('abandoned_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('signup_journeys');
    }
};
