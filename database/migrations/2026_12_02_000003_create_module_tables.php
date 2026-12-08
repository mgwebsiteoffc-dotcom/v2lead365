<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Module-based access + the SMB modules (tasks, projects, meetings, notes, targets,
 * invoices/quotations, greetings, team chat, hiring, HRMS, payroll).
 * Every table is guarded so the migration can run on a database that already has it.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Per-team-member module access (null = use the role defaults; admins always get everything)
        if (!Schema::hasColumn('users', 'module_access')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('module_access')->nullable()->after('role');
            });
        }

        if (!Schema::hasTable('projects')) {
            Schema::create('projects', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('name', 160);
                $table->string('client_name', 160)->nullable();
                $table->text('description')->nullable();
                $table->string('status', 20)->default('active')->index();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tasks')) {
            Schema::create('tasks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('project_id')->nullable()->index();
                $table->unsignedBigInteger('lead_id')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('assigned_to')->nullable()->index();
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->string('status', 20)->default('todo')->index();
                $table->string('priority', 10)->default('medium');
                $table->date('due_date')->nullable()->index();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('meetings')) {
            Schema::create('meetings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('lead_id')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('title', 200);
                $table->string('contact_name', 160)->nullable();
                $table->string('contact_phone', 24)->nullable();
                $table->string('location', 255)->nullable();
                $table->dateTime('starts_at')->index();
                $table->dateTime('ends_at')->nullable();
                $table->text('notes')->nullable();
                $table->string('status', 20)->default('scheduled')->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('notes')) {
            Schema::create('notes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('lead_id')->nullable()->index();
                $table->string('title', 200);
                $table->text('body')->nullable();
                $table->boolean('pinned')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('targets')) {
            Schema::create('targets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('period', 7)->index();
                $table->string('metric', 20);
                $table->decimal('target', 14, 2);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('sales_documents')) {
            Schema::create('sales_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('lead_id')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('type', 12)->index();
                $table->string('number', 30);
                $table->date('document_date');
                $table->date('due_date')->nullable();
                $table->string('customer_name', 160);
                $table->string('customer_phone', 24)->nullable();
                $table->string('customer_email', 160)->nullable();
                $table->string('customer_gstin', 20)->nullable();
                $table->json('items');
                $table->decimal('subtotal', 14, 2)->default(0);
                $table->decimal('tax_amount', 14, 2)->default(0);
                $table->decimal('total', 14, 2)->default(0);
                $table->string('status', 20)->default('draft')->index();
                $table->text('note')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('greetings')) {
            Schema::create('greetings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->string('title', 160);
                $table->string('occasion', 40);
                $table->text('message');
                $table->string('audience', 20)->default('all_leads');
                $table->dateTime('scheduled_at')->nullable();
                $table->string('status', 20)->default('draft')->index();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('chat_messages')) {
            Schema::create('chat_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->text('body');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('job_postings')) {
            Schema::create('job_postings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->string('title', 160);
                $table->string('department', 120)->nullable();
                $table->string('location', 120)->nullable();
                $table->string('employment_type', 40)->nullable();
                $table->text('description')->nullable();
                $table->string('status', 20)->default('open')->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('candidates')) {
            Schema::create('candidates', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('job_posting_id')->nullable()->index();
                $table->string('name', 160);
                $table->string('email', 160)->nullable();
                $table->string('phone', 24)->nullable();
                $table->string('stage', 20)->default('applied')->index();
                $table->unsignedInteger('expected_salary')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('staff_profiles')) {
            Schema::create('staff_profiles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('designation', 120)->nullable();
                $table->string('department', 120)->nullable();
                $table->date('joining_date')->nullable();
                $table->unsignedInteger('monthly_salary')->nullable();
                $table->string('location', 160)->nullable();
                $table->unsignedTinyInteger('monthly_leave_days')->default(2);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('attendance')) {
            Schema::create('attendance', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->date('date')->index();
                $table->string('status', 12)->default('present');
                $table->string('note', 160)->nullable();
                $table->timestamps();
                $table->unique(['organization_id', 'user_id', 'date']);
            });
        }

        if (!Schema::hasTable('leave_requests')) {
            Schema::create('leave_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->date('from_date');
                $table->date('to_date');
                $table->string('reason', 255)->nullable();
                $table->string('status', 12)->default('pending')->index();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('payroll_runs')) {
            Schema::create('payroll_runs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('organization_id')->index();
                $table->string('month', 7)->index();
                $table->string('status', 12)->default('draft');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->unique(['organization_id', 'month']);
            });
        }

        if (!Schema::hasTable('payroll_items')) {
            Schema::create('payroll_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('payroll_run_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('designation', 120)->nullable();
                $table->unsignedInteger('monthly_salary')->default(0);
                $table->unsignedTinyInteger('days_in_month')->default(30);
                $table->unsignedTinyInteger('days_present')->default(0);
                $table->unsignedTinyInteger('leave_days')->default(0);
                $table->unsignedInteger('net_pay')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (['payroll_items', 'payroll_runs', 'leave_requests', 'attendance', 'staff_profiles', 'candidates', 'job_postings', 'chat_messages', 'greetings', 'sales_documents', 'targets', 'notes', 'meetings', 'tasks', 'projects'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
