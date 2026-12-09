<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Hiring: richer roles (salary, openings, public apply link) and candidate interview details. Additive only. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('job_postings')) {
            Schema::table('job_postings', function (Blueprint $table) {
                if (!Schema::hasColumn('job_postings', 'salary_min')) {
                    $table->unsignedInteger('salary_min')->nullable()->after('employment_type');
                }
                if (!Schema::hasColumn('job_postings', 'salary_max')) {
                    $table->unsignedInteger('salary_max')->nullable()->after('salary_min');
                }
                if (!Schema::hasColumn('job_postings', 'openings')) {
                    $table->unsignedTinyInteger('openings')->default(1)->after('salary_max');
                }
                if (!Schema::hasColumn('job_postings', 'public_uuid')) {
                    $table->uuid('public_uuid')->nullable()->unique()->after('status');
                }
            });
        }

        // Existing roles get a public apply link too
        if (Schema::hasColumn('job_postings', 'public_uuid')) {
            foreach (\Illuminate\Support\Facades\DB::table('job_postings')->whereNull('public_uuid')->pluck('id') as $id) {
                \Illuminate\Support\Facades\DB::table('job_postings')->where('id', $id)->update(['public_uuid' => (string) \Illuminate\Support\Str::uuid()]);
            }
        }

        if (Schema::hasTable('candidates')) {
            Schema::table('candidates', function (Blueprint $table) {
                if (!Schema::hasColumn('candidates', 'source')) {
                    $table->string('source', 120)->nullable()->after('expected_salary');
                }
                if (!Schema::hasColumn('candidates', 'interview_at')) {
                    $table->dateTime('interview_at')->nullable()->after('source');
                }
                if (!Schema::hasColumn('candidates', 'interview_notes')) {
                    $table->text('interview_notes')->nullable()->after('interview_at');
                }
                if (!Schema::hasColumn('candidates', 'rating')) {
                    $table->unsignedTinyInteger('rating')->nullable()->after('interview_notes');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('job_postings')) {
            Schema::table('job_postings', function (Blueprint $table) {
                foreach (['salary_min', 'salary_max', 'openings', 'public_uuid'] as $column) {
                    if (Schema::hasColumn('job_postings', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('candidates')) {
            Schema::table('candidates', function (Blueprint $table) {
                foreach (['source', 'interview_at', 'interview_notes', 'rating'] as $column) {
                    if (Schema::hasColumn('candidates', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
