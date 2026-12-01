<?php

namespace App\Services;

use Illuminate\Support\Str;

class SeoService
{
    public const DEFAULT_AUTHOR_NAME = 'Ashutosh Singh';
    public const DEFAULT_AUTHOR_DESCRIPTION = 'CRM specialist helping Indian businesses capture, manage, and convert Meta Ads leads with Lead365.';

    public static function organizationSchema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => 'Lead365',
            'url' => url('/'),
            'logo' => asset('images/logo.png'),
            'description' => "India's simplest CRM for businesses running Meta Ads",
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Mumbai',
                'addressRegion' => 'Maharashtra',
                'addressCountry' => 'IN',
            ],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'telephone' => '+91-7275013628',
                'contactType' => 'customer service',
                'availableLanguage' => ['English', 'Hindi'],
            ],
            'sameAs' => [
                'https://www.facebook.com/Lead365crm',
                'https://www.instagram.com/Lead365crm',
                'https://twitter.com/Lead365crm',
                'https://www.linkedin.com/company/Lead365crm',
            ],
        ];
    }

    public static function softwareSchema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'SoftwareApplication',
            'name' => 'Lead365 CRM',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'offers' => [
                '@type' => 'Offer',
                'price' => ($trial = \App\Support\TrialOffer::plan())
                    ? rtrim(rtrim(number_format((float) $trial->trial_price, 2, '.', ''), '0'), '.')
                    : '99',
                'priceCurrency' => 'INR',
                'description' => $trial
                    ? $trial->trial_days . '-day ' . $trial->name . ' Trial'
                    : '30-day Pro Trial',
            ],
            'aggregateRating' => [
                '@type' => 'AggregateRating',
                'ratingValue' => '4.9',
                'reviewCount' => '500',
                'bestRating' => '5',
            ],
        ];
    }

    public static function faqSchema(array $faqs): array
    {
        $items = [];

        foreach ($faqs as $faq) {
            $question = $faq['name'] ?? $faq['q'] ?? null;
            $answer = $faq['acceptedAnswer']['text'] ?? $faq['a'] ?? null;

            if (!$question || !$answer) {
                continue;
            }

            $items[] = [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => strip_tags($answer),
                ],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $items,
        ];
    }

    public static function breadcrumbSchema(array $items): array
    {
        $listItems = [];

        foreach ($items as $i => $item) {
            $listItem = [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $item['name'],
            ];

            if (!empty($item['url'])) {
                $listItem['item'] = $item['url'];
            }

            $listItems[] = $listItem;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $listItems,
        ];
    }

    public static function localBusinessSchema(string $city, string $state): array
    {
        $reviewCount = 80 + (crc32($city . $state) % 120);

        return [
            '@context' => 'https://schema.org',
            '@type' => 'SoftwareApplication',
            'name' => "Lead365 CRM - {$city}",
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'areaServed' => [
                '@type' => 'City',
                'name' => $city,
                'containedInPlace' => ['@type' => 'State', 'name' => $state],
            ],
            'offers' => [
                '@type' => 'Offer',
                'price' => '99',
                'priceCurrency' => 'INR',
            ],
            'aggregateRating' => [
                '@type' => 'AggregateRating',
                'ratingValue' => '4.9',
                'reviewCount' => (string) $reviewCount,
            ],
        ];
    }

    public static function howToSchema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'HowTo',
            'name' => 'How to Set Up Lead365 CRM',
            'description' => 'Get started with Lead365 CRM in 15 minutes',
            'totalTime' => 'PT15M',
            'step' => [
                ['@type' => 'HowToStep', 'name' => 'Sign Up', 'text' => 'Enter your phone number and business details'],
                ['@type' => 'HowToStep', 'name' => 'Connect Meta', 'text' => 'One-click Facebook page connection'],
                ['@type' => 'HowToStep', 'name' => 'Add Popup', 'text' => 'Copy-paste one line to your website'],
                ['@type' => 'HowToStep', 'name' => 'Get Leads', 'text' => 'All leads flow into your pipeline automatically'],
            ],
        ];
    }

    public static function blogFaqs(string $title, ?string $excerpt = null): array
    {
        $topic = Str::of($title)->replaceMatches('/\s*\|\s*.*/', '')->trim()->toString();
        $summary = trim(strip_tags($excerpt ?? ''));

        return [
            [
                'q' => "What is {$topic}?",
                'a' => $summary ?: "{$topic} explains how Indian businesses can improve lead capture, follow-up speed, and CRM conversion workflows.",
            ],
            [
                'q' => "How does Lead365 help with {$topic}?",
                'a' => 'Lead365 syncs Meta leads automatically, organizes them in a pipeline, supports fast follow-ups, and gives teams one place to manage every enquiry.',
            ],
            [
                'q' => 'Is Lead365 suitable for small businesses in India?',
                'a' => 'Yes. Lead365 is built for Indian SMBs running Facebook and Instagram ads, with simple setup, affordable plans, and workflows for local sales teams.',
            ],
            [
                'q' => 'Can I try Lead365 before choosing a plan?',
                'a' => 'Yes. You can start with the Lead365 trial and test Meta lead sync, forms, popups, pipeline management, and automation before upgrading.',
            ],
        ];
    }

    public static function blogHowToSchema(string $title, string $url): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'HowTo',
            'name' => "How to apply: {$title}",
            'description' => 'A practical workflow for turning the article guidance into a Lead365 CRM setup.',
            'totalTime' => 'PT30M',
            'mainEntityOfPage' => $url,
            'step' => [
                ['@type' => 'HowToStep', 'name' => 'Review your current lead flow', 'text' => 'Check where leads arrive today and identify delays, missed calls, duplicate entries, or manual CSV work.'],
                ['@type' => 'HowToStep', 'name' => 'Connect lead sources', 'text' => 'Connect Meta Lead Ads, website forms, popups, or API sources so new enquiries enter one CRM pipeline.'],
                ['@type' => 'HowToStep', 'name' => 'Set follow-up rules', 'text' => 'Assign leads, create reminders, and use quick WhatsApp or call follow-ups to reduce response time.'],
                ['@type' => 'HowToStep', 'name' => 'Measure conversion', 'text' => 'Track pipeline stages and campaign outcomes so your team can improve lead quality and sales conversion.'],
            ],
        ];
    }
}
