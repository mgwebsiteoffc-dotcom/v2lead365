<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE leads MODIFY source ENUM(
            'meta_ad','facebook_ad','instagram_ad',
            'entry_popup','exit_popup','floating_widget','lead_form',
            'manual','import','api','other','google_ad','magicbricks','justdial'
        ) NOT NULL DEFAULT 'manual'");
    }

    public function down(): void
    {
        DB::table('leads')->where('source', 'justdial')->update(['source' => 'other']);

        DB::statement("ALTER TABLE leads MODIFY source ENUM(
            'meta_ad','facebook_ad','instagram_ad',
            'entry_popup','exit_popup','floating_widget','lead_form',
            'manual','import','api','other','google_ad','magicbricks'
        ) NOT NULL DEFAULT 'manual'");
    }
};
