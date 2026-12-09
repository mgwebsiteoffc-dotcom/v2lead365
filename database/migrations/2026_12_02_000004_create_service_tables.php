<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Service Management: customer service jobs (repair, installation, AMC visits…)
 * with a status timeline. Additive only — guarded so it can run on any database.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('service_jobs')) {
            Schema::create('service_jobs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('lead_id')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('assigned_to')->nullable()->index();
                $table->string('number', 20)->index();
                $table->string('title', 200);
                $table->string('customer_name', 160);
                $table->string('customer_phone', 24)->nullable();
                $table->string('address', 255)->nullable();
                $table->string('type', 30)->default('repair')->index();
                $table->string('priority', 10)->default('medium');
                $table->string('status', 20)->default('requested')->index();
                $table->text('description')->nullable();
                $table->dateTime('scheduled_at')->nullable();
                $table->dateTime('completed_at')->nullable();
                $table->decimal('amount', 12, 2)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('service_updates')) {
            Schema::create('service_updates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('service_job_id')->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('status_from', 20)->nullable();
                $table->string('status_to', 20)->nullable();
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_updates');
        Schema::dropIfExists('service_jobs');
    }
};
