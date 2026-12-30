<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Free',
                'slug' => 'free',
                'plan_key' => 'free',
                'description' => 'Perfect to get started',
                'monthly_price' => 0,
                'annual_price' => 0,
                'leads_limit' => 100,
                'users_limit' => 1,
                'forms_limit' => 1,
                'widgets_limit' => 1,
                'features' => [
                    'meta_sync' => 'manual',
                    'whatsapp' => false,
                    'reports' => false,
                    'api_access' => false,
                    'automations' => false,
                ],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'plan_key' => 'starter',
                'description' => 'For growing businesses',
                'monthly_price' => 799,
                'annual_price' => 7990,
                'leads_limit' => 1000,
                'users_limit' => 3,
                'forms_limit' => 5,
                'widgets_limit' => 5,
                'features' => [
                    'meta_sync' => 'realtime',
                    'whatsapp' => true,
                    'reports' => true,
                    'api_access' => false,
                    'automations' => true,
                    'call_tracking' => true,
                ],
                'razorpay_monthly_plan_id' => '',
                'razorpay_annual_plan_id' => '',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'plan_key' => 'pro',
                'description' => 'For serious sales teams',
                'monthly_price' => 1999,
                'annual_price' => 19990,
                'leads_limit' => 5000,
                'users_limit' => 10,
                'forms_limit' => -1,
                'widgets_limit' => -1,
                'features' => [
                    'meta_sync' => 'realtime',
                    'whatsapp' => true,
                    'reports' => true,
                    'api_access' => true,
                    'automations' => true,
                    'call_tracking' => true,
                    'ab_testing' => true,
                    'priority_support' => true,
                ],
                // Add-ons bundled in the package (Super Admin → Plans → "Add-ons included")
                'addons' => ['ai_chat', 'speed_to_lead'],
                'razorpay_monthly_plan_id' => '',
                'razorpay_annual_plan_id' => '',
                'is_active' => true,
                'trial_enabled' => true,
                'trial_price' => 99,
                'trial_days' => 30,
                'sort_order' => 3,
            ],
            [
                'name' => 'Business',
                'slug' => 'business',
                'plan_key' => 'business',
                'description' => 'For large teams',
                'monthly_price' => 4999,
                'annual_price' => 49990,
                'leads_limit' => -1,
                'users_limit' => 25,
                'forms_limit' => -1,
                'widgets_limit' => -1,
                'features' => [
                    'meta_sync' => 'realtime',
                    'whatsapp' => true,
                    'reports' => true,
                    'api_access' => true,
                    'automations' => true,
                    'call_tracking' => true,
                    'ab_testing' => true,
                    'white_label' => true,
                    'dedicated_support' => true,
                    'custom_domain' => true,
                ],
                // Add-ons bundled in the package
                'addons' => ['whatsapp_ads', 'ai_chat', 'ai_qualification', 'call_intelligence', 'speed_to_lead', 'whatsapp_flows'],
                'razorpay_monthly_plan_id' => '',
                'razorpay_annual_plan_id' => '',
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }

        $this->command->info(' Subscription plans seeded.');
    }
}