<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Serves the pipeline board: org + not archived + per-stage, newest first
        Schema::table('leads', function (Blueprint $table) {
            $table->index(['organization_id', 'is_archived', 'pipeline_stage_id', 'created_at'], 'leads_pipeline_board_idx');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropIndex('leads_pipeline_board_idx');
        });
    }
};
