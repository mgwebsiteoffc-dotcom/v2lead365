<?php

namespace App\Support;

use App\Models\WhatsappFlowTemplate;
use App\Services\WhatsappFlowCompiler;

/**
 * Starter WhatsApp Flow library (prototype V3 → "Starter Flow Library").
 *
 * Each template is written in the visual-builder data shape the Lead365 flow
 * builder produces, then compiled with WhatsappFlowCompiler so the stored
 * `screens` are Meta Flow JSON (v3) ready to be sent to the Graph API.
 * Business owners clone a template ("Use template"), tweak copy and publish.
 */
class WhatsappFlowTemplateLibrary
{
    /** @return array<string, array{name: string, industry: string, description: string, screens: array<int, array<string, mixed>>}> */
    public static function templates(): array
    {
        return [
            'emi_calculator' => [
                'name' => 'EMI Calculator',
                'industry' => 'real_estate',
                'description' => 'Lead picks a loan amount and tenure inside WhatsApp; the EMI estimate goes straight back into the chat. Completion counts as an intent signal (+15).',
                'screens' => [[
                    'id' => 'EMI_CALCULATOR',
                    'title' => 'EMI Calculator',
                    'terminal' => true,
                    'fields' => [
                        ['type' => 'text_heading', 'text' => 'EMI Calculator'],
                        ['type' => 'text_body', 'text' => "Choose a loan amount and tenure. We'll send your monthly EMI estimate right here on WhatsApp."],
                        ['type' => 'text_input', 'name' => 'name', 'label' => 'Your name', 'required' => true],
                        ['type' => 'dropdown', 'name' => 'loan_amount', 'label' => 'Loan amount', 'required' => true, 'options' => self::options(['20 Lakhs', '30 Lakhs', '40 Lakhs', '50 Lakhs', '75 Lakhs', '1 Crore'])],
                        ['type' => 'dropdown', 'name' => 'tenure', 'label' => 'Tenure', 'required' => true, 'options' => self::options(['10 years', '15 years', '20 years', '25 years', '30 years'])],
                        ['type' => 'footer', 'label' => 'Get my EMI', 'action' => 'complete'],
                    ],
                ]],
            ],

            'site_visit_booking' => [
                'name' => 'Site Visit Booking',
                'industry' => 'real_estate',
                'description' => 'Three taps — project, date, time slot — and the visit is booked. Lead365 creates the lead task and reminders.',
                'screens' => [[
                    'id' => 'SITE_VISIT',
                    'title' => 'Book a Site Visit',
                    'terminal' => true,
                    'fields' => [
                        ['type' => 'text_heading', 'text' => 'Book a Site Visit'],
                        ['type' => 'text_body', 'text' => 'Pick a project and a slot. Our team will confirm on WhatsApp within 15 minutes.'],
                        ['type' => 'text_input', 'name' => 'name', 'label' => 'Your name', 'required' => true],
                        ['type' => 'dropdown', 'name' => 'project', 'label' => 'Project', 'required' => true, 'options' => self::options(['Project One', 'Project Two', 'Project Three'])],
                        ['type' => 'date_picker', 'name' => 'visit_date', 'label' => 'Preferred date', 'required' => true],
                        ['type' => 'dropdown', 'name' => 'visit_slot', 'label' => 'Time slot', 'required' => true, 'options' => self::options(['10:00 AM', '11:30 AM', '2:00 PM', '4:00 PM'])],
                        ['type' => 'footer', 'label' => 'Book Visit', 'action' => 'complete'],
                    ],
                ]],
            ],

            'price_configurator' => [
                'name' => 'Price Configurator',
                'industry' => 'real_estate',
                'description' => 'Build-your-home: BHK, floor and amenities — the quote is sent back into the same chat.',
                'screens' => [[
                    'id' => 'PRICE_CONFIG',
                    'title' => 'Price Configurator',
                    'terminal' => true,
                    'fields' => [
                        ['type' => 'text_heading', 'text' => 'Build Your Home'],
                        ['type' => 'text_body', 'text' => 'Tell us what you need and we will send a price quote for matching units on WhatsApp.'],
                        ['type' => 'text_input', 'name' => 'name', 'label' => 'Your name', 'required' => true],
                        ['type' => 'dropdown', 'name' => 'bhk', 'label' => 'Configuration', 'required' => true, 'options' => self::options(['2 BHK', '3 BHK', '4 BHK'])],
                        ['type' => 'dropdown', 'name' => 'floor', 'label' => 'Floor preference', 'required' => true, 'options' => self::options(['Lower floor', 'Mid floor', 'Higher floor'])],
                        ['type' => 'checkbox_group', 'name' => 'amenities', 'label' => 'Must-have amenities', 'required' => false, 'options' => self::options(['Covered parking', 'Clubhouse', 'Gym', 'Swimming pool'])],
                        ['type' => 'footer', 'label' => 'Get Price Quote', 'action' => 'complete'],
                    ],
                ]],
            ],

            'demo_booking' => [
                'name' => 'Demo Class Booking',
                'industry' => 'coaching',
                'description' => 'Coaching institutes: course + preferred time, booked inside WhatsApp.',
                'screens' => [[
                    'id' => 'DEMO_BOOKING',
                    'title' => 'Book a Free Demo',
                    'terminal' => true,
                    'fields' => [
                        ['type' => 'text_heading', 'text' => 'Book a Free Demo Class'],
                        ['type' => 'text_body', 'text' => 'Choose a course and a convenient time. We will share the demo link on WhatsApp.'],
                        ['type' => 'text_input', 'name' => 'name', 'label' => 'Student name', 'required' => true],
                        ['type' => 'dropdown', 'name' => 'course', 'label' => 'Course', 'required' => true, 'options' => self::options(['Course One', 'Course Two', 'Course Three'])],
                        ['type' => 'dropdown', 'name' => 'preferred_time', 'label' => 'Preferred time', 'required' => true, 'options' => self::options(['Morning 8 - 10', 'Afternoon 2 - 4', 'Evening 6 - 8'])],
                        ['type' => 'footer', 'label' => 'Book Demo', 'action' => 'complete'],
                    ],
                ]],
            ],

            'clinic_appointment' => [
                'name' => 'Clinic Appointment',
                'industry' => 'clinic',
                'description' => 'Clinics: department, date and slot collected in WhatsApp — no phone tag.',
                'screens' => [[
                    'id' => 'CLINIC_APPOINTMENT',
                    'title' => 'Book an Appointment',
                    'terminal' => true,
                    'fields' => [
                        ['type' => 'text_heading', 'text' => 'Book an Appointment'],
                        ['type' => 'text_body', 'text' => 'Pick a department, date and slot. Our front desk will confirm on WhatsApp.'],
                        ['type' => 'text_input', 'name' => 'patient_name', 'label' => 'Patient name', 'required' => true],
                        ['type' => 'dropdown', 'name' => 'department', 'label' => 'Department', 'required' => true, 'options' => self::options(['General physician', 'Dental', 'Dermatology', 'Pediatrics'])],
                        ['type' => 'date_picker', 'name' => 'preferred_date', 'label' => 'Preferred date', 'required' => true],
                        ['type' => 'dropdown', 'name' => 'slot', 'label' => 'Slot', 'required' => true, 'options' => self::options(['9:00 AM', '11:00 AM', '1:00 PM', '4:00 PM'])],
                        ['type' => 'footer', 'label' => 'Request Appointment', 'action' => 'complete'],
                    ],
                ]],
            ],

            'gym_trial_pass' => [
                'name' => 'Gym Trial Pass',
                'industry' => 'gym',
                'description' => 'Gyms: a free trial pass booked in three taps, with an opt-in for terms.',
                'screens' => [[
                    'id' => 'TRIAL_PASS',
                    'title' => 'Claim a Free Trial',
                    'terminal' => true,
                    'fields' => [
                        ['type' => 'text_heading', 'text' => 'Claim a Free Trial Pass'],
                        ['type' => 'text_body', 'text' => 'Try any one day, on us. Pick a date and we will keep a pass ready at the front desk.'],
                        ['type' => 'text_input', 'name' => 'name', 'label' => 'Your name', 'required' => true],
                        ['type' => 'dropdown', 'name' => 'plan_interest', 'label' => 'Interested in', 'required' => true, 'options' => self::options(['Monthly', 'Quarterly', 'Annual'])],
                        ['type' => 'date_picker', 'name' => 'trial_date', 'label' => 'Trial date', 'required' => true],
                        ['type' => 'opt_in', 'name' => 'agree_terms', 'label' => 'I agree to the gym rules and safety terms', 'required' => true],
                        ['type' => 'footer', 'label' => 'Claim Pass', 'action' => 'complete'],
                    ],
                ]],
            ],
        ];
    }

    /** @param  array<int, string>  $titles */
    protected static function options(array $titles): array
    {
        return array_map(fn (string $title) => ['id' => strtolower(str_replace([' ', ':'], ['_', ''], $title)), 'title' => $title], $titles);
    }

    /** Compile every template and store it (idempotent, keyed by slug). */
    public static function seed(): int
    {
        $compiler = app(WhatsappFlowCompiler::class);
        $count = 0;

        foreach (self::templates() as $slug => $template) {
            $builder = ['screens' => $template['screens']];
            $errors = $compiler->validateForSubmission($compiler->compile($builder));

            if (! empty($errors)) {
                \Log::channel('whatsapp')->warning('WhatsApp flow template failed validation', ['slug' => $slug, 'errors' => $errors]);
                continue;
            }

            WhatsappFlowTemplate::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $template['name'],
                    'industry' => $template['industry'],
                    'description' => $template['description'],
                    'screens' => $compiler->compile($builder),
                ]
            );

            $count++;
        }

        return $count;
    }
}
