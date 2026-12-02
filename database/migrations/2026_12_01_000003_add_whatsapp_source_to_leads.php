<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function usesMysqlEnum(): bool
    {
        return in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }

    public function up(): void
    {
        if (!$this->usesMysqlEnum()) {
            return;
        }

        DB::statement("ALTER TABLE leads MODIFY source ENUM(
            'meta_ad','facebook_ad','instagram_ad',
            'entry_popup','exit_popup','floating_widget','lead_form',
            'manual','import','api','other','google_ad','magicbricks','justdial','whatsapp'
        ) NOT NULL DEFAULT 'manual'");
    }

    public function down(): void
    {
        if (!$this->usesMysqlEnum()) {
            return;
        }

        DB::table('leads')->where('source', 'whatsapp')->update(['source' => 'other']);

        DB::statement("ALTER TABLE leads MODIFY source ENUM(
            'meta_ad','facebook_ad','instagram_ad',
            'entry_popup','exit_popup','floating_widget','lead_form',
            'manual','import','api','other','google_ad','magicbricks','justdial'
        ) NOT NULL DEFAULT 'manual'");
    }
};
