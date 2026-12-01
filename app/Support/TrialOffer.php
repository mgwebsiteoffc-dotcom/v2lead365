<?php

namespace App\Support;

use App\Models\SubscriptionPlan;
use Illuminate\Support\Arr;

/**
 * Keeps marketing copy in sync with the trial plan configured in
 * Super Admin > Plans. Copy is written with the original launch offer
 * ("₹99", "30 days", ₹1,999/month) and rewritten to the live values.
 */
class TrialOffer
{
    protected static bool $resolved = false;
    protected static ?SubscriptionPlan $plan = null;

    public static function plan(): ?SubscriptionPlan
    {
        if (!static::$resolved) {
            static::$plan = SubscriptionPlan::trialPlan();
            static::$resolved = true;
        }

        return static::$plan;
    }

    public static function text(?string $text): ?string
    {
        $plan = static::plan();

        if (!$plan || !$text) {
            return $text;
        }

        $price = rtrim(rtrim(number_format((float) $plan->trial_price, 2, '.', ''), '0'), '.');
        $days = (int) $plan->trial_days;

        $map = [
            '₹99' => '₹' . $price,
            'INR 99' => 'INR ' . $price,
            '30-day' => $days . '-day',
            '30-Day' => $days . '-Day',
            '30 days' => $days . ' days',
            '30 Days' => $days . ' Days',
            // Translated copy
            '30 दिन' => $days . ' दिन',
            '30 நாட்கள்' => $days . ' நாட்கள்',
        ];

        if ((float) $plan->monthly_price > 0) {
            $map['₹1,999/month'] = '₹' . number_format((float) $plan->monthly_price) . '/month';
        }
        if ((float) $plan->annual_price > 0) {
            $map['₹19,990/year'] = '₹' . number_format((float) $plan->annual_price) . '/year';
        }

        return strtr($text, $map);
    }

    /**
     * Rewrite every string of the website translation group (all languages
     * share the same launch-offer numbers) for the current request.
     */
    public static function applyToTranslations(): void
    {
        if (!static::plan()) {
            return;
        }

        $translator = app('translator');

        foreach (array_unique([app()->getLocale(), app()->getFallbackLocale()]) as $locale) {
            $translator->load('*', 'website', $locale);

            $lines = [];
            foreach (Arr::dot((array) $translator->get('website', [], $locale, false)) as $key => $value) {
                if (is_string($value)) {
                    $lines["website.$key"] = static::text($value);
                }
            }

            $translator->addLines($lines, $locale);
        }
    }
}
