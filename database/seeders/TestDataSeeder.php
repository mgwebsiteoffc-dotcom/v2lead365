<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\PipelineStage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TestDataSeeder extends Seeder
{
    public function run(): void
    {
        // Create Organization
        $org = Organization::create([
            'name' => 'Sharma Properties',
            'slug' => 'sharma-properties-' . Str::random(6),
            'industry' => 'real_estate',
            'phone' => '9876543210',
            'email' => 'info@sharmaproperties.com',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'plan' => 'starter',
            'plan_expires_at' => now()->addYear(),
        ]);

        // Create Admin User
        $admin = User::create([
            'organization_id' => $org->id,
            'name' => 'Rahul Sharma',
            'phone' => '9876543210',
            'email' => 'rahul@sharmaproperties.com',
            'phone_verified_at' => now(),
            'role' => 'admin',
        ]);

        // Create Agent
        $agent = User::create([
            'organization_id' => $org->id,
            'name' => 'Priya Mehta',
            'phone' => '8765432109',
            'email' => 'priya@sharmaproperties.com',
            'phone_verified_at' => now(),
            'role' => 'agent',
        ]);

        // Create Pipeline Stages
        $stages = [];
        $stageData = config('leadflow.pipeline_templates.real_estate');
        foreach ($stageData as $index => $data) {
            $stages[] = PipelineStage::create([
                'organization_id' => $org->id,
                'name' => $data['name'],
                'color' => $data['color'],
                'position' => $data['position'],
                'is_won' => $data['is_won'] ?? false,
                'is_lost' => $data['is_lost'] ?? false,
                'is_default' => $index === 0,
            ]);
        }

        // Sample lead data
        $leads = [
            ['name' => 'Rajesh Kumar', 'phone' => '9876500001', 'email' => 'rajesh@gmail.com', 'city' => 'Mumbai', 'source' => 'meta_ad', 'priority' => 'hot', 'deal_value' => 6000000, 'tags' => ['2BHK', 'Andheri']],
            ['name' => 'Priya Patel', 'phone' => '9876500002', 'email' => 'priya.p@gmail.com', 'city' => 'Mumbai', 'source' => 'meta_ad', 'priority' => 'warm', 'deal_value' => 4500000, 'tags' => ['3BHK', 'Bandra']],
            ['name' => 'Amit Singh', 'phone' => '9876500003', 'email' => 'amit.s@gmail.com', 'city' => 'Pune', 'source' => 'entry_popup', 'priority' => 'hot', 'deal_value' => 3500000, 'tags' => ['Villa']],
            ['name' => 'Sunita Verma', 'phone' => '9876500004', 'email' => 'sunita@gmail.com', 'city' => 'Delhi', 'source' => 'lead_form', 'priority' => 'normal', 'deal_value' => 2500000],
            ['name' => 'Vikram Desai', 'phone' => '9876500005', 'city' => 'Mumbai', 'source' => 'meta_ad', 'priority' => 'warm', 'deal_value' => 5500000, 'tags' => ['Premium']],
            ['name' => 'Kavita Reddy', 'phone' => '9876500006', 'email' => 'kavita@gmail.com', 'city' => 'Bangalore', 'source' => 'exit_popup', 'priority' => 'cold', 'deal_value' => 7000000],
            ['name' => 'Deepak Gupta', 'phone' => '9876500007', 'city' => 'Mumbai', 'source' => 'manual', 'priority' => 'hot', 'deal_value' => 8000000, 'tags' => ['Penthouse', 'Sea View']],
            ['name' => 'Meena Chopra', 'phone' => '9876500008', 'email' => 'meena@gmail.com', 'city' => 'Chennai', 'source' => 'meta_ad', 'priority' => 'warm', 'deal_value' => 3000000],
            ['name' => 'Arun Joshi', 'phone' => '9876500009', 'city' => 'Pune', 'source' => 'lead_form', 'priority' => 'normal', 'deal_value' => 4000000],
            ['name' => 'Rohit Malhotra', 'phone' => '9876500010', 'email' => 'rohit.m@gmail.com', 'city' => 'Mumbai', 'source' => 'meta_ad', 'priority' => 'hot', 'deal_value' => 12000000, 'tags' => ['Luxury', 'South Mumbai']],
            ['name' => 'Sneha Rao', 'phone' => '9876500011', 'city' => 'Hyderabad', 'source' => 'entry_popup', 'priority' => 'warm', 'deal_value' => 2800000],
            ['name' => 'Manish Tiwari', 'phone' => '9876500012', 'email' => 'manish@gmail.com', 'city' => 'Delhi', 'source' => 'meta_ad', 'priority' => 'cold', 'deal_value' => 1500000],
            ['name' => 'Anita Shah', 'phone' => '9876500013', 'city' => 'Mumbai', 'source' => 'manual', 'priority' => 'warm', 'deal_value' => 5000000],
            ['name' => 'Ravi Krishnan', 'phone' => '9876500014', 'email' => 'ravi.k@gmail.com', 'city' => 'Bangalore', 'source' => 'lead_form', 'priority' => 'hot', 'deal_value' => 9500000, 'tags' => ['4BHK']],
            ['name' => 'Pooja Sharma', 'phone' => '9876500015', 'city' => 'Jaipur', 'source' => 'meta_ad', 'priority' => 'normal', 'deal_value' => 2000000],
        ];

        foreach ($leads as $index => $leadData) {
            $stageIndex = $index % count($stages);
            $assignedTo = $index % 3 === 0 ? $agent->id : ($index % 3 === 1 ? $admin->id : null);

            $lead = Lead::create([
                'organization_id' => $org->id,
                'pipeline_stage_id' => $stages[$stageIndex]->id,
                'assigned_to' => $assignedTo,
                'created_by' => $admin->id,
                'name' => $leadData['name'],
                'phone' => $leadData['phone'],
                'email' => $leadData['email'] ?? null,
                'city' => $leadData['city'] ?? null,
                'source' => $leadData['source'],
                'source_campaign' => $leadData['source'] === 'meta_ad' ? 'Mumbai_Properties_Jan25' : null,
                'priority' => $leadData['priority'],
                'deal_value' => $leadData['deal_value'] ?? null,
                'tags' => $leadData['tags'] ?? null,
                'created_at' => now()->subDays(rand(0, 14))->subHours(rand(0, 23)),
            ]);

            $org->increment('leads_count');

            // Add activities
            Activity::create([
                'organization_id' => $org->id,
                'lead_id' => $lead->id,
                'user_id' => null,
                'type' => $leadData['source'] === 'meta_ad' ? 'meta_lead_captured' : ($leadData['source'] === 'lead_form' ? 'form_captured' : 'note'),
                'content' => 'Lead captured from ' . $leadData['source'],
                'created_at' => $lead->created_at,
            ]);

            // Random follow-up activities
            if ($index % 2 === 0) {
                Activity::create([
                    'organization_id' => $org->id,
                    'lead_id' => $lead->id,
                    'user_id' => $admin->id,
                    'type' => 'call',
                    'content' => 'Called and discussed requirements. Interested in ' . ($leadData['tags'][0] ?? '2BHK') . '.',
                    'created_at' => $lead->created_at->addHours(rand(1, 48)),
                ]);
            }
        }

         // Create a follow-up for testing
        \App\Models\FollowUp::create([
            'organization_id' => $org->id,
            'lead_id' => Lead::where('organization_id', $org->id)->first()->id,
            'user_id' => $admin->id,
            'type' => 'call',
            'scheduled_at' => now()->addHours(2),
            'notes' => 'Discuss property requirements',
            'status' => 'pending',
        ]);

        \App\Models\FollowUp::create([
            'organization_id' => $org->id,
            'lead_id' => Lead::where('organization_id', $org->id)->skip(1)->first()->id,
            'user_id' => $admin->id,
            'type' => 'whatsapp',
            'scheduled_at' => now()->subHours(3),
            'notes' => 'Send property brochure',
            'status' => 'pending',
        ]);

        // Create a sample form
        \App\Models\LeadForm::create([
            'organization_id' => $org->id,
            'name' => 'Property Enquiry Form',
            'slug' => 'property-enquiry-' . \Illuminate\Support\Str::random(8),
            'title' => 'Interested in a Property?',
            'description' => 'Fill this form and our team will contact you within 24 hours.',
            'fields' => [
                ['id' => \Illuminate\Support\Str::uuid()->toString(), 'type' => 'text', 'name' => 'name', 'label' => 'Full Name', 'placeholder' => 'Your name', 'required' => true, 'width' => 'full'],
                ['id' => \Illuminate\Support\Str::uuid()->toString(), 'type' => 'phone', 'name' => 'phone', 'label' => 'Phone', 'placeholder' => '9876543210', 'required' => true, 'width' => 'half'],
                ['id' => \Illuminate\Support\Str::uuid()->toString(), 'type' => 'email', 'name' => 'email', 'label' => 'Email', 'placeholder' => 'you@example.com', 'required' => false, 'width' => 'half'],
                ['id' => \Illuminate\Support\Str::uuid()->toString(), 'type' => 'select', 'name' => 'property_type', 'label' => 'Property Type', 'required' => true, 'width' => 'half', 'options' => ['1 BHK', '2 BHK', '3 BHK', '4 BHK', 'Villa']],
                ['id' => \Illuminate\Support\Str::uuid()->toString(), 'type' => 'select', 'name' => 'budget', 'label' => 'Budget', 'required' => true, 'width' => 'half', 'options' => ['Under ₹25L', '₹25L-₹50L', '₹50L-₹1Cr', 'Above ₹1Cr']],
            ],
            'submit_button_text' => 'Get Quote',
            'thank_you_message' => 'Thank you! Our team will call you within 24 hours.',
            'button_color' => '#3B82F6',
            'is_active' => true,
        ]);

        // Create a sample widget
        \App\Models\Widget::create([
            'organization_id' => $org->id,
            'name' => 'Welcome Popup',
            'type' => 'entry_popup',
            'embed_key' => \Illuminate\Support\Str::random(32),
            'config' => [
                'headline' => '🏠 Find Your Dream Home!',
                'description' => 'Get personalized property recommendations. Free consultation!',
                'submit_text' => 'Get Started ✨',
                'thank_you_message' => 'Thank you! We\'ll call you shortly.',
                'background_color' => '#FFFFFF',
                'text_color' => '#1F2937',
                'button_color' => '#3B82F6',
                'button_text_color' => '#FFFFFF',
                'show_branding' => true,
                'fields' => [
                    ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'placeholder' => 'Your name', 'required' => true],
                    ['name' => 'phone', 'label' => 'Phone', 'type' => 'phone', 'placeholder' => '9876543210', 'required' => true],
                ],
            ],
            'trigger_settings' => [
                'trigger_type' => 'time_delay',
                'delay_seconds' => 5,
                'show_frequency' => 'once_per_session',
                'show_on_mobile' => true,
            ],
            'is_active' => true,
        ]);

        $this->command->info("✅ Test data created with forms and widgets!");

        $this->command->info("   Organization: {$org->name}");
        $this->command->info("   Admin Phone: {$admin->phone} (use this to login)");
        $this->command->info("   Agent Phone: {$agent->phone}");
        $this->command->info("   Leads: {$org->leads_count}");
    }
}