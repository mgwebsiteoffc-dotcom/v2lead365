<?php

namespace App\Support;

/** Starter question sets per industry for the AI qualification agent. */
class AiQualificationSettingsStarter
{
    public const DEFAULT_HANDOVER = ['call me', 'human se baat karo', 'price batao', 'band karo', 'stop'];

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

    public static function for(string $key): ?array
    {
        return [
            'real_estate' => self::REAL_ESTATE,
            'coaching' => self::COACHING,
            'fitness' => self::FITNESS,
            'healthcare' => self::HEALTHCARE,
        ][$key] ?? null;
    }
}
