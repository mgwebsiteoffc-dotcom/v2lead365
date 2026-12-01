<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_integrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('portal', 32); // magicbricks, ...
            $table->string('webhook_token', 64)->unique();
            $table->text('webhook_secret');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_webhook_at')->nullable();
            $table->unsignedInteger('total_leads')->default(0);
            $table->timestamps();

            $table->unique(['organization_id', 'portal']);
        });

        DB::statement("ALTER TABLE leads MODIFY source ENUM(
            'meta_ad','facebook_ad','instagram_ad',
            'entry_popup','exit_popup','floating_widget','lead_form',
            'manual','import','api','other','google_ad','magicbricks'
        ) NOT NULL DEFAULT 'manual'");
    }

    public function down(): void
    {
        DB::table('leads')->where('source', 'magicbricks')->update(['source' => 'other']);

        DB::statement("ALTER TABLE leads MODIFY source ENUM(
            'meta_ad','facebook_ad','instagram_ad',
            'entry_popup','exit_popup','floating_widget','lead_form',
            'manual','import','api','other','google_ad'
        ) NOT NULL DEFAULT 'manual'");

        Schema::dropIfExists('portal_integrations');
    }
};
