<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add-on marketplace.
 *
 * `addons` is the catalogue the Super Admin maintains (name, price, period,
 * features, status). Customers buy an add-on on top of any plan — the purchase
 * itself is stored in organizations.settings.addons (see Organization::setAddon)
 * with the Payment row of type "addon_purchase".
 *
 * `subscription_plans.addons` lets a plan package include add-ons, so a customer
 * on a higher plan gets them without buying separately.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('addons')) {
            Schema::create('addons', function (Blueprint $table) {
                $table->id();
                $table->string('key', 60)->unique();      // stable identifier used by code: whatsapp_ads
                $table->string('name');
                $table->string('tagline')->nullable();
                $table->text('description')->nullable();
                $table->decimal('price', 10, 2)->default(0);
                $table->string('currency', 8)->default('INR');
                $table->string('period', 12)->default('month'); // month | year | one_time
                $table->string('icon', 60)->nullable()->default('package');
                $table->string('gates_module', 60)->nullable(); // module key that requires this add-on (null = nothing gated)
                $table->json('features')->nullable();      // bullet list shown on the card
                $table->boolean('popular')->default(false);
                $table->string('status', 12)->default('live'); // live | hidden
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('subscription_plans', 'addons')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $table->json('addons')->nullable()->after('integrations'); // keys of add-ons included in the plan
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('subscription_plans', 'addons')) {
            Schema::table('subscription_plans', function (Blueprint $table) {
                $table->dropColumn('addons');
            });
        }

        Schema::dropIfExists('addons');
    }
};
