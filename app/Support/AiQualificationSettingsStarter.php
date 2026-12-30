<?php

namespace App\Support;

/** Starter question sets per industry for the AI qualification agent. */
class AiQualificationSettingsStarter
{
    public const DEFAULT_HANDOVER = ['call me', 'human se baat karo', 'price batao', 'band karo', 'stop messaging', 'stop messages'];

    public const REAL_ESTATE = [
        ['type' => 'choice', 'question' => 'Which configuration are you looking for?', 'options' => ['1 BHK', '2 BHK', '3 BHK', 'Plot / Villa']],
        ['type' => 'choice', 'question' => 'What is your budget range?', 'options' => ['Under 50L', '50L – 80L', '80L – 1.2 Cr', '1.2 Cr+']],
        ['type' => 'text', 'question' => 'Which area or project are you interested in?', 'options' => null],
        ['type' => 'choice', 'question' => 'When do you plan to buy?', 'options' => ['This month', '1–3 months', '3–6 months', 'Just exploring']],
        ['type' => 'choice', 'question' => 'Would you like to book a site visit this weekend?', 'options' => ['Yes, Saturday', 'Yes, Sunday', 'Call me first']],
    ];

    public const COACHING = [
        ['type' => 'choice', 'question' => 'Which course are you interested in?', 'options' => ['Foundation', 'Advanced', 'Crash course', 'Not sure']],
        ['type' => 'choice', 'question' => 'When do you want to start?', 'options' => ['This month', 'Next batch', 'Just exploring']],
        ['type' => 'choice', 'question' => 'Would you like a free demo class?', 'options' => ['Yes, this week', 'Yes, next week', 'Call me first']],
    ];

    public const FITNESS = [
        ['type' => 'choice', 'question' => 'What is your main goal?', 'options' => ['Weight loss', 'Muscle gain', 'General fitness', 'Not sure']],
        ['type' => 'choice', 'question' => 'When would you like to start?', 'options' => ['Today', 'This week', 'This month']],
        ['type' => 'choice', 'question' => 'Would you like a free trial session?', 'options' => ['Yes', 'Call me first']],
    ];

    public const HEALTHCARE = [
        ['type' => 'choice', 'question' => 'What would you like to book?', 'options' => ['Consultation', 'Follow-up', 'Diagnostic test']],
        ['type' => 'choice', 'question' => 'Preferred day?', 'options' => ['Today', 'Tomorrow', 'This week']],
        ['type' => 'text', 'question' => 'Any symptoms or reports we should know about?', 'options' => null],
    ];

    public const AUTOMOBILE = [
        ['type' => 'choice', 'question' => 'Which model are you interested in?', 'options' => ['Hatchback', 'Sedan', 'SUV', 'Not sure yet']],
        ['type' => 'choice', 'question' => 'Are you financing or paying outright?', 'options' => ['Financing', 'Outright', 'Need EMI details']],
        ['type' => 'choice', 'question' => 'Would you like to book a test drive?', 'options' => ['Yes, this week', 'Yes, next week', 'Call me first']],
    ];

    public const WEDDING = [
        ['type' => 'choice', 'question' => 'What are you planning?', 'options' => ['Wedding', 'Engagement', 'Birthday', 'Corporate event']],
        ['type' => 'text', 'question' => 'What is the event date and city?', 'options' => null],
        ['type' => 'choice', 'question' => 'Approximate guest count?', 'options' => ['Under 100', '100 – 300', '300 – 500', '500+']],
        ['type' => 'choice', 'question' => 'Would you like a consultation call this week?', 'options' => ['Yes', 'Call me first']],
    ];

    public const HOME_SERVICES = [
        ['type' => 'choice', 'question' => 'Which service do you need?', 'options' => ['Cleaning', 'Pest control', 'Plumbing', 'Electrical', 'Appliance repair']],
        ['type' => 'text', 'question' => 'What is the address and a preferred date?', 'options' => null],
        ['type' => 'choice', 'question' => 'How urgent is it?', 'options' => ['Today', 'This week', 'Anytime']],
    ];

    public const B2B = [
        ['type' => 'choice', 'question' => 'What are you looking for help with?', 'options' => ['Website', 'Marketing', 'Consulting', 'Staffing', 'Something else']],
        ['type' => 'text', 'question' => 'Tell us a little about your company and the requirement.', 'options' => null],
        ['type' => 'choice', 'question' => 'What is your timeline?', 'options' => ['Immediately', 'This month', 'This quarter', 'Exploring']],
        ['type' => 'choice', 'question' => 'Would you like a discovery call?', 'options' => ['Yes', 'Send a proposal first']],
    ];

    public const ECOMMERCE = [
        ['type' => 'text', 'question' => 'Which product are you interested in?', 'options' => null],
        ['type' => 'choice', 'question' => 'What do you need help with?', 'options' => ['Price / offer', 'Size or variant', 'Delivery', 'Bulk order']],
        ['type' => 'choice', 'question' => 'When do you want it delivered?', 'options' => ['Today', 'This week', 'Anytime']],
    ];

    public const INSURANCE = [
        ['type' => 'choice', 'question' => 'Which policy are you looking for?', 'options' => ['Term life', 'Health', 'Motor', 'Travel', 'Investment']],
        ['type' => 'text', 'question' => 'What is your age and annual income (for a quote)?', 'options' => null],
        ['type' => 'choice', 'question' => 'When are you planning to buy?', 'options' => ['This week', 'This month', 'Comparing options']],
    ];

    public const RESTAURANT = [
        ['type' => 'choice', 'question' => 'What would you like to do?', 'options' => ['Book a table', 'Order takeaway', 'Plan an event']],
        ['type' => 'text', 'question' => 'For how many guests, and when?', 'options' => null],
    ];

    public const GENERAL = [
        ['type' => 'text', 'question' => 'What are you looking for?', 'options' => null],
        ['type' => 'choice', 'question' => 'When do you need it?', 'options' => ['Immediately', 'This week', 'This month', 'Exploring']],
        ['type' => 'choice', 'question' => 'Would you like a call back from our team?', 'options' => ['Yes, now', 'Yes, later today', 'Just send details']],
    ];

    /** Industry key (config leadflow.industries) → question set. */
    public const BY_INDUSTRY = [
        'real_estate' => self::REAL_ESTATE,
        'coaching' => self::COACHING,
        'gym_fitness' => self::FITNESS,
        'fitness' => self::FITNESS,
        'healthcare' => self::HEALTHCARE,
        'automobile' => self::AUTOMOBILE,
        'wedding_events' => self::WEDDING,
        'home_services' => self::HOME_SERVICES,
        'b2b_services' => self::B2B,
        'digital_agency' => self::B2B,
        'ecommerce' => self::ECOMMERCE,
        'insurance' => self::INSURANCE,
        'restaurant' => self::RESTAURANT,
        'other' => self::GENERAL,
    ];

    public static function for(string $key): ?array
    {
        return self::BY_INDUSTRY[$key] ?? null;
    }
}
