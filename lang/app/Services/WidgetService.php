<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Widget;
use Illuminate\Support\Str;

class WidgetService
{
    /**
     * Create a new widget
     */
    public function createWidget(int $organizationId, array $data): Widget
    {
        $organization = Organization::findOrFail($organizationId);
        $limits = $organization->getPlanLimits();

        if ($limits['widgets_limit'] !== -1) {
            $currentCount = Widget::where('organization_id', $organizationId)->count();
            if ($currentCount >= $limits['widgets_limit']) {
                throw new \Exception('Widget limit reached for your plan. Please upgrade.');
            }
        }

        return Widget::create([
            'organization_id' => $organizationId,
            'name' => $data['name'],
            'type' => $data['type'],
            'embed_key' => Str::random(32),
            'config' => $data['config'] ?? $this->getDefaultConfig($data['type']),
            'trigger_settings' => $data['trigger_settings'] ?? $this->getDefaultTrigger($data['type']),
            'is_active' => true,
        ]);
    }

    /**
     * Update a widget
     */
    public function updateWidget(Widget $widget, array $data): Widget
    {
        $widget->update($data);
        return $widget->fresh();
    }

    /**
     * Default widget config by type
     */
    public function getDefaultConfig(string $type): array
    {
        $base = [
            'headline' => '',
            'description' => '',
            'submit_text' => 'Submit',
            'thank_you_message' => 'Thank you! We\'ll get back to you soon.',
            'background_color' => '#FFFFFF',
            'text_color' => '#1F2937',
            'button_color' => '#3B82F6',
            'button_text_color' => '#FFFFFF',
            'overlay_color' => 'rgba(0,0,0,0.5)',
            'border_radius' => '16',
            'show_branding' => true,
            'fields' => [
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'placeholder' => 'Your name', 'required' => true],
                ['name' => 'phone', 'label' => 'Phone', 'type' => 'phone', 'placeholder' => '9876543210', 'required' => true],
            ],
        ];

        return match ($type) {
            'entry_popup' => array_merge($base, [
                'headline' => '🎉 Welcome!',
                'description' => 'Get 20% OFF on your first order!',
                'submit_text' => 'Claim Offer ✨',
                'position' => 'center',
                'width' => '420',
                'show_image' => false,
                'image_url' => null,
            ]),
            'exit_popup' => array_merge($base, [
                'headline' => '⏳ Wait!',
                'description' => 'Before you go... Get a FREE consultation worth ₹2,999!',
                'submit_text' => 'Yes, I Want It!',
                'position' => 'center',
                'width' => '420',
                'show_image' => false,
                'image_url' => null,
            ]),
            'floating_button' => array_merge($base, [
                'headline' => '💬 Need Help?',
                'description' => 'Chat with us',
                'submit_text' => 'Send',
                'position' => 'bottom-right',
                'button_icon' => 'chat',
                'button_label' => 'Chat with us',
                'width' => '350',
            ]),
            'slide_in_bar' => array_merge($base, [
                'headline' => '📞 Book a Free Call',
                'description' => '',
                'submit_text' => 'Book Now',
                'position' => 'bottom',
                'bar_color' => '#1F2937',
                'bar_text_color' => '#FFFFFF',
                'width' => 'full',
            ]),
            default => $base,
        };
    }

    /**
     * Default trigger settings
     */
    public function getDefaultTrigger(string $type): array
    {
        return match ($type) {
            'entry_popup' => [
                'trigger_type' => 'time_delay',
                'delay_seconds' => 3,
                'show_frequency' => 'once_per_session',
                'show_on_mobile' => true,
                'pages' => 'all',
                'specific_pages' => [],
            ],
            'exit_popup' => [
                'trigger_type' => 'exit_intent',
                'delay_seconds' => 0,
                'show_frequency' => 'once_per_session',
                'show_on_mobile' => true,
                'mobile_trigger' => 'scroll_up',
                'pages' => 'all',
                'specific_pages' => [],
            ],
            'floating_button' => [
                'trigger_type' => 'immediate',
                'delay_seconds' => 0,
                'show_frequency' => 'always',
                'show_on_mobile' => true,
                'pages' => 'all',
            ],
            'slide_in_bar' => [
                'trigger_type' => 'scroll_percent',
                'scroll_percent' => 50,
                'show_frequency' => 'once_per_session',
                'show_on_mobile' => true,
                'pages' => 'all',
            ],
            default => [
                'trigger_type' => 'time_delay',
                'delay_seconds' => 3,
                'show_frequency' => 'once_per_session',
                'show_on_mobile' => true,
                'pages' => 'all',
            ],
        };
    }

    /**
     * Get widget templates
     */
    public function getWidgetTemplates(): array
    {
        return [
            'entry_popup' => [
                ['name' => 'Welcome Offer', 'headline' => '🎉 Welcome!', 'description' => 'Get 20% OFF on your first order!', 'submit_text' => 'Claim Offer ✨'],
                ['name' => 'Free Ebook', 'headline' => '📚 Free Guide', 'description' => 'Download our free guide to success', 'submit_text' => 'Download Free'],
                ['name' => 'Newsletter', 'headline' => '📧 Stay Updated', 'description' => 'Get the latest news and offers', 'submit_text' => 'Subscribe'],
            ],
            'exit_popup' => [
                ['name' => 'Dont Go', 'headline' => '⏳ Wait!', 'description' => 'Before you go... Get a FREE consultation worth ₹2,999!', 'submit_text' => 'Yes, I Want It!'],
                ['name' => 'Last Chance', 'headline' => '🔥 Last Chance!', 'description' => 'Exclusive 30% discount - only for you!', 'submit_text' => 'Grab Deal'],
                ['name' => 'Feedback', 'headline' => '💬 Quick Feedback', 'description' => 'Tell us why you\'re leaving', 'submit_text' => 'Submit Feedback'],
            ],
            'floating_button' => [
                ['name' => 'Chat Button', 'headline' => '💬 Need Help?', 'description' => 'Chat with our team', 'submit_text' => 'Send Message'],
                ['name' => 'Book Call', 'headline' => '📞 Book a Call', 'description' => 'Schedule a free consultation', 'submit_text' => 'Book Now'],
            ],
            'slide_in_bar' => [
                ['name' => 'CTA Bar', 'headline' => '📞 Book a Free Call', 'description' => 'Limited slots available', 'submit_text' => 'Book Now'],
                ['name' => 'Offer Bar', 'headline' => '🎁 Special Offer!', 'description' => 'Use code SAVE20 for 20% off', 'submit_text' => 'Get Offer'],
            ],
        ];
    }
}