<?php

namespace App\Services;

use App\Models\LeadForm;
use App\Models\Organization;
use Illuminate\Support\Str;

class FormService
{
    /**
     * Create a new form
     */
    public function createForm(int $organizationId, array $data): LeadForm
    {
        $organization = Organization::findOrFail($organizationId);
        $limits = $organization->getPlanLimits();

        if ($limits['forms_limit'] !== -1) {
            $currentCount = LeadForm::where('organization_id', $organizationId)->count();
            if ($currentCount >= $limits['forms_limit']) {
                throw new \Exception('Form limit reached for your plan. Please upgrade.');
            }
        }

        return LeadForm::create([
            'organization_id' => $organizationId,
            'name' => $data['name'],
            'slug' => Str::slug($data['name']) . '-' . Str::random(8),
            'title' => $data['title'] ?? $data['name'],
            'description' => $data['description'] ?? null,
            'fields' => $data['fields'],
            'settings' => $data['settings'] ?? $this->getDefaultSettings(),
            'submit_button_text' => $data['submit_button_text'] ?? 'Submit',
            'thank_you_message' => $data['thank_you_message'] ?? 'Thank you! We\'ll get back to you soon.',
            'redirect_url' => $data['redirect_url'] ?? null,
            'background_color' => $data['background_color'] ?? '#FFFFFF',
            'button_color' => $data['button_color'] ?? '#3B82F6',
            'text_color' => $data['text_color'] ?? '#1F2937',
            'is_active' => true,
        ]);
    }

    /**
     * Update a form
     */
    public function updateForm(LeadForm $form, array $data): LeadForm
    {
        $form->update($data);
        return $form->fresh();
    }

    /**
     * Get default form settings
     */
    public function getDefaultSettings(): array
    {
        return [
            'show_title' => true,
            'show_description' => true,
            'show_branding' => true,
            'after_submit' => 'message', // message, redirect
            'notification_email' => null,
            'auto_respond' => false,
            'auto_respond_message' => null,
        ];
    }

    /**
     * Get default form fields
     */
    public function getDefaultFields(): array
    {
        return [
            [
                'id' => Str::uuid()->toString(),
                'type' => 'text',
                'name' => 'name',
                'label' => 'Full Name',
                'placeholder' => 'Enter your name',
                'required' => true,
                'width' => 'full',
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'phone',
                'name' => 'phone',
                'label' => 'Phone Number',
                'placeholder' => '9876543210',
                'required' => true,
                'width' => 'half',
            ],
            [
                'id' => Str::uuid()->toString(),
                'type' => 'email',
                'name' => 'email',
                'label' => 'Email Address',
                'placeholder' => 'you@example.com',
                'required' => false,
                'width' => 'half',
            ],
        ];
    }

    /**
     * Get available field types
     */
    public function getFieldTypes(): array
    {
        return [
            'text' => ['label' => 'Text', 'icon' => 'edit'],
            'phone' => ['label' => 'Phone', 'icon' => 'smartphone'],
            'email' => ['label' => 'Email', 'icon' => 'mail'],
            'number' => ['label' => 'Number', 'icon' => 'hash'],
            'textarea' => ['label' => 'Text Area', 'icon' => 'file-text'],
            'select' => ['label' => 'Dropdown', 'icon' => 'file-text'],
            'radio' => ['label' => 'Radio Buttons', 'icon' => 'circle'],
            'checkbox' => ['label' => 'Checkbox', 'icon' => 'check-square'],
            'date' => ['label' => 'Date', 'icon' => 'calendar'],
            'city' => ['label' => 'City', 'icon' => 'map-pin'],
            'hidden' => ['label' => 'Hidden Field', 'icon' => ''],
        ];
    }

    /**
     * Get industry-specific form templates
     */
    public function getFormTemplates(): array
    {
        return [
            'contact' => [
                'name' => 'Contact Form',
                'description' => 'Simple contact form with name, phone, email',
                'fields' => [
                    ['id' => Str::uuid()->toString(), 'type' => 'text', 'name' => 'name', 'label' => 'Full Name', 'placeholder' => 'Your name', 'required' => true, 'width' => 'full'],
                    ['id' => Str::uuid()->toString(), 'type' => 'phone', 'name' => 'phone', 'label' => 'Phone', 'placeholder' => '9876543210', 'required' => true, 'width' => 'half'],
                    ['id' => Str::uuid()->toString(), 'type' => 'email', 'name' => 'email', 'label' => 'Email', 'placeholder' => 'you@example.com', 'required' => false, 'width' => 'half'],
                    ['id' => Str::uuid()->toString(), 'type' => 'textarea', 'name' => 'message', 'label' => 'Message', 'placeholder' => 'How can we help you?', 'required' => false, 'width' => 'full'],
                ],
            ],
            'real_estate' => [
                'name' => 'Property Enquiry',
                'description' => 'Real estate lead capture form',
                'fields' => [
                    ['id' => Str::uuid()->toString(), 'type' => 'text', 'name' => 'name', 'label' => 'Full Name', 'placeholder' => 'Your name', 'required' => true, 'width' => 'full'],
                    ['id' => Str::uuid()->toString(), 'type' => 'phone', 'name' => 'phone', 'label' => 'Phone', 'placeholder' => '9876543210', 'required' => true, 'width' => 'half'],
                    ['id' => Str::uuid()->toString(), 'type' => 'email', 'name' => 'email', 'label' => 'Email', 'placeholder' => 'you@example.com', 'required' => false, 'width' => 'half'],
                    ['id' => Str::uuid()->toString(), 'type' => 'select', 'name' => 'property_type', 'label' => 'Property Type', 'required' => true, 'width' => 'half', 'options' => ['1 BHK', '2 BHK', '3 BHK', '4 BHK', 'Villa', 'Plot', 'Commercial']],
                    ['id' => Str::uuid()->toString(), 'type' => 'select', 'name' => 'budget', 'label' => 'Budget Range', 'required' => true, 'width' => 'half', 'options' => ['Under ₹25L', '₹25L - ₹50L', '₹50L - ₹1Cr', '₹1Cr - ₹2Cr', 'Above ₹2Cr']],
                    ['id' => Str::uuid()->toString(), 'type' => 'city', 'name' => 'city', 'label' => 'Preferred Location', 'placeholder' => 'City or Area', 'required' => false, 'width' => 'full'],
                ],
            ],
            'coaching' => [
                'name' => 'Course Enquiry',
                'description' => 'Coaching institute enquiry form',
                'fields' => [
                    ['id' => Str::uuid()->toString(), 'type' => 'text', 'name' => 'name', 'label' => 'Student Name', 'placeholder' => 'Full name', 'required' => true, 'width' => 'full'],
                    ['id' => Str::uuid()->toString(), 'type' => 'phone', 'name' => 'phone', 'label' => 'Phone', 'placeholder' => '9876543210', 'required' => true, 'width' => 'half'],
                    ['id' => Str::uuid()->toString(), 'type' => 'email', 'name' => 'email', 'label' => 'Email', 'placeholder' => 'you@example.com', 'required' => false, 'width' => 'half'],
                    ['id' => Str::uuid()->toString(), 'type' => 'select', 'name' => 'course', 'label' => 'Course Interested In', 'required' => true, 'width' => 'full', 'options' => ['Course A', 'Course B', 'Course C', 'Not Sure']],
                    ['id' => Str::uuid()->toString(), 'type' => 'select', 'name' => 'when_join', 'label' => 'When do you plan to join?', 'required' => false, 'width' => 'half', 'options' => ['Immediately', 'This Month', 'Next Month', 'In 3 Months']],
                ],
            ],
            'free_consultation' => [
                'name' => 'Free Consultation',
                'description' => 'Book a free consultation',
                'fields' => [
                    ['id' => Str::uuid()->toString(), 'type' => 'text', 'name' => 'name', 'label' => 'Your Name', 'placeholder' => 'Full name', 'required' => true, 'width' => 'full'],
                    ['id' => Str::uuid()->toString(), 'type' => 'phone', 'name' => 'phone', 'label' => 'Phone', 'placeholder' => '9876543210', 'required' => true, 'width' => 'half'],
                    ['id' => Str::uuid()->toString(), 'type' => 'email', 'name' => 'email', 'label' => 'Email', 'placeholder' => 'you@example.com', 'required' => false, 'width' => 'half'],
                    ['id' => Str::uuid()->toString(), 'type' => 'date', 'name' => 'preferred_date', 'label' => 'Preferred Date', 'required' => false, 'width' => 'half'],
                    ['id' => Str::uuid()->toString(), 'type' => 'select', 'name' => 'preferred_time', 'label' => 'Preferred Time', 'required' => false, 'width' => 'half', 'options' => ['10:00 AM', '11:00 AM', '12:00 PM', '2:00 PM', '3:00 PM', '4:00 PM', '5:00 PM']],
                    ['id' => Str::uuid()->toString(), 'type' => 'textarea', 'name' => 'message', 'label' => 'Tell us about your requirement', 'placeholder' => 'Brief description...', 'required' => false, 'width' => 'full'],
                ],
            ],
        ];
    }
}