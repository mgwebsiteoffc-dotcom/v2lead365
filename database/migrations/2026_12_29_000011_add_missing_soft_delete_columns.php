<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Models that use SoftDeletes but whose tables were created without a
 * deleted_at column (older databases, or create-migrations written before the
 * trait was added). Every query on such a model failed with
 * "Unknown column '<table>.deleted_at' in 'where clause'".
 */
return new class extends Migration
{
    /** model table => column to place deleted_at after */
    private const TABLES = [
        'ai_agents' => 'updated_at',
        'contacts' => 'updated_at',
        'message_templates' => 'updated_at',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table => $after) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, function (Blueprint $blueprint) use ($after) {
                    $blueprint->softDeletes()->after($after);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::TABLES) as $table) {
            if (Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->dropSoftDeletes();
                });
            }
        }
    }
};
