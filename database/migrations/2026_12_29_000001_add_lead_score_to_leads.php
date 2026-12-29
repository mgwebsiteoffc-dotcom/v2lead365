<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // Rep-priority score (0–100) shown on the Hot leads queue. Computed from
            // reply recency, waiting-for-reply state, priority, stage, source and
            // contact completeness; reasons explain the number to the rep.
            $table->unsignedTinyInteger('lead_score')->nullable()->after('priority');
            $table->json('score_reasons')->nullable()->after('lead_score');
            $table->timestamp('scored_at')->nullable()->after('score_reasons');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn(['lead_score', 'score_reasons', 'scored_at']);
        });
    }
};
