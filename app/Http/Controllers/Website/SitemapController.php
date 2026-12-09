<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $posts = BlogPost::published()->latest('published_at')->get();
        $cities = config('languages.cities', []);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        // Static pages
        $staticPages = [
            ['url' => route('website.home'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['url' => route('website.features'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ...array_map(fn (string $slug) => [
                'url' => route('website.feature', $slug),
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ], \App\Support\FeatureCatalog::slugs()),
            ['url' => route('website.pricing'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['url' => route('website.trial'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['url' => route('website.about'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['url' => route('website.contact'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['url' => route('website.use-cases'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['url' => route('website.free-tools.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['url' => route('website.whatsapp-automations.index'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['url' => route('website.reviews'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['url' => route('website.careers'), 'priority' => '0.4', 'changefreq' => 'monthly'],
            ['url' => route('website.help'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['url' => route('blog.index'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['url' => route('website.cities'), 'priority' => '0.7', 'changefreq' => 'weekly'],
            ...array_map(fn (string $slug) => [
                'url' => route('website.free-tools.show', $slug),
                'priority' => '0.6',
                'changefreq' => 'monthly',
            ], [
                'facebook-leads-viewer',
                'privacy-policy-generator',
                'whatsapp-bulk-sender',
                'whatsapp-without-saving-number',
                'lead-capture-form',
                'linkedin-leads-viewer',
                'lead-distribution',
                'whatsapp-auto-responder',
            ]),
            ...array_map(fn (string $slug) => [
                'url' => route('website.whatsapp-automations.show', $slug),
                'priority' => '0.6',
                'changefreq' => 'monthly',
            ], ['auto-responder', 'campaigns', 'chat-monitoring']),
        ];

        foreach ($staticPages as $page) {
            $xml .= '<url>';
            $xml .= '<loc>' . htmlspecialchars($page['url']) . '</loc>';
            $xml .= '<lastmod>' . now()->startOfDay()->toW3cString() . '</lastmod>';
            $xml .= '<changefreq>' . $page['changefreq'] . '</changefreq>';
            $xml .= '<priority>' . $page['priority'] . '</priority>';
            $xml .= '</url>';
        }

        // City pages
        foreach ($cities as $slug => $city) {
            $xml .= '<url>';
            $xml .= '<loc>' . htmlspecialchars(route('website.city', $slug)) . '</loc>';
            $xml .= '<lastmod>' . now()->startOfDay()->toW3cString() . '</lastmod>';
            $xml .= '<changefreq>weekly</changefreq>';
            $xml .= '<priority>0.8</priority>';
            $xml .= '</url>';
        }

        // Blog posts
        foreach ($posts as $post) {
            $xml .= '<url>';
            $xml .= '<loc>' . htmlspecialchars(route('blog.show', $post->slug)) . '</loc>';
            $xml .= '<lastmod>' . $post->updated_at->toW3cString() . '</lastmod>';
            $xml .= '<changefreq>monthly</changefreq>';
            $xml .= '<priority>0.7</priority>';
            $xml .= '</url>';
        }

        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $disallow = [
            '/dashboard',
            '/leads',
            '/pipeline',
            '/settings',
            '/super-admin',
            '/api/',
            '/webhook/',
        ];

        // Standard web crawlers (Google, Bing, etc.) plus every major AI /
        // answer-engine crawler, so assistants like ChatGPT, Claude, Perplexity
        // and Google's AI Overviews can read and cite the public marketing
        // pages. Each gets the same allow/disallow policy as the default rule.
        $agents = [
            '*',
            'GPTBot',
            'ChatGPT-User',
            'OAI-SearchBot',
            'ClaudeBot',
            'Claude-Web',
            'anthropic-ai',
            'PerplexityBot',
            'Perplexity-User',
            'Google-Extended',
            'Applebot-Extended',
            'Bingbot',
            'CCBot',
            'cohere-ai',
            'Meta-ExternalAgent',
            'Meta-ExternalFetcher',
            'Bytespider',
            'DuckAssistBot',
        ];

        $block = "Allow: /\n";
        foreach ($disallow as $path) {
            $block .= "Disallow: {$path}\n";
        }

        $content = '';
        foreach ($agents as $agent) {
            $content .= "User-agent: {$agent}\n";
            $content .= $block . "\n";
        }

        $content .= "Sitemap: " . url('/sitemap.xml') . "\n";

        return response($content, 200)->header('Content-Type', 'text/plain');
    }

    /**
     * llms.txt — a plain-language site summary for LLM-based assistants and
     * answer engines (ChatGPT, Claude, Perplexity, etc.), per the emerging
     * llmstxt.org convention. Facts mirror SeoService::organizationSchema()
     * and softwareSchema() so entity data stays consistent across surfaces.
     */
    public function llmsTxt(): Response
    {
        $lines = [
            '# Lead365 CRM',
            '',
            '> India\'s simplest CRM that auto-syncs Meta (Facebook & Instagram) leads, captures website visitors with popups and forms, and manages the full sales pipeline in one place.',
            '',
            \App\Support\TrialOffer::text('Lead365 is a SoftwareApplication (BusinessApplication) built for Indian small and medium businesses that run Meta Ads. It connects Facebook and Instagram Lead Ads, website popups, lead forms, WhatsApp automation, call tracking, and Meta Conversions API into a single CRM pipeline. Plans start with a 30-day Pro trial for INR 99.'),
            '',
            '## Key pages',
            '',
            '- [Home](' . route('website.home') . '): Product overview, features, pricing summary, testimonials, and FAQ.',
            '- [Features](' . route('website.features') . '): Full feature list — lead capture (Meta Lead Ads, popups, forms), pipeline, automation, Conversions API, invoices & quotations, targets, bulk campaigns (email/WhatsApp/SMS), tasks, projects, calendar, meetings, notes, team chat, greetings, service jobs, hiring, attendance & leave, payroll.',
            ...array_map(fn (string $slug) => '- [' . \App\Support\FeatureCatalog::find($slug)['name'] . '](' . route('website.feature', $slug) . '): ' . \App\Support\FeatureCatalog::find($slug)['short'], \App\Support\FeatureCatalog::slugs()),
            '- [Pricing](' . route('website.pricing') . '): Plans and pricing, billed monthly or annually.',
            '- [Industries](' . route('website.industries') . '): Industry-specific workflows (real estate, education/coaching, healthcare, D2C/e-commerce, B2B services).',
            '- [Use Cases](' . route('website.use-cases') . '): Lead workflows for Meta, websites, LinkedIn, WhatsApp, and distribution.',
            '- [Free Tools](' . route('website.free-tools.index') . '): Eight browser-first utilities for lead CSVs, WhatsApp links, policy drafts, and form markup.',
            '- [WhatsApp Automations](' . route('website.whatsapp-automations.index') . '): Lead365 WhatsApp workflows and related tools.',
            '- [Customer Reviews](' . route('website.reviews') . '): Published customer stories managed in the Lead365 CMS.',
            '- [Cities](' . route('website.cities') . '): City-specific landing pages across India.',
            '- [Blog](' . route('blog.index') . '): Guides on Meta Ads lead management, CRM workflows, and WhatsApp automation for Indian businesses.',
            '- [Help Guide](' . route('website.help') . '): Product and support resources.',
            '- [About](' . route('website.about') . '): Company mission and background.',
            '- [Contact](' . route('website.contact') . '): Support channels (WhatsApp, email, phone).',
            \App\Support\TrialOffer::text('- [Start trial](' . route('website.trial') . '): Sign up for the INR 99, 30-day Pro trial.'),
            '',
            '## Facts',
            '',
            '- Organization: Lead365, headquartered in Mumbai, Maharashtra, India.',
            '- Product: Lead365 CRM, a web-based BusinessApplication.',
            \App\Support\TrialOffer::text('- Pricing: INR 99 for a 30-day Pro trial; paid plans continue afterward.'),
            '- Contact: see ' . route('website.contact') . ' for WhatsApp, phone, and email.',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines) . "\n", 200)
            ->header('Content-Type', 'text/plain; charset=utf-8');
    }
}
