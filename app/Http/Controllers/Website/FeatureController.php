<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Services\SeoService;
use App\Support\FeatureCatalog;
use Illuminate\View\View;

class FeatureController extends Controller
{
    /**
     * /features — overview of every product feature, each linking to its own page.
     */
    public function index(): View
    {
        $features = FeatureCatalog::all();
        $grouped = [];
        foreach ($features as $slug => $feature) {
            $grouped[$feature['group'] ?? 'sales'][$slug] = $feature;
        }

        $schemas = [
            SeoService::softwareSchema(),
            FeatureCatalog::itemListSchema(),
        ];

        $breadcrumbs = [
            ['name' => 'Home', 'url' => route('website.home')],
            ['name' => 'Features'],
        ];

        return view('website.features', [
            'features' => $features,
            'grouped' => $grouped,
            'schemas' => $schemas,
            'breadcrumbs' => $breadcrumbs,
        ]);
    }

    /**
     * /features/{slug} — detailed page for one feature with HowTo + FAQ JSON-LD.
     */
    public function show(string $feature): View
    {
        $entry = FeatureCatalog::find($feature);

        if ($entry === null) {
            abort(404);
        }

        $faqs = array_map(
            fn (array $faq): array => ['q' => $faq['q'] ?? '', 'a' => $faq['a'] ?? ''],
            (array) ($entry['faqs'] ?? [])
        );

        $schemas = [
            SeoService::softwareSchema(),
            FeatureCatalog::howToSchema($entry),
            SeoService::faqSchema($faqs),
        ];

        $breadcrumbs = [
            ['name' => 'Home', 'url' => route('website.home')],
            ['name' => 'Features', 'url' => route('website.features')],
            ['name' => (string) $entry['name']],
        ];

        return view('website.feature', [
            'slug' => $feature,
            'feature' => $entry,
            'stats' => [
                'businesses' => \App\Models\Organization::count() + 500,
                'leads_captured' => \App\Models\Lead::count() + 25000,
            ],
            'related' => FeatureCatalog::related($entry),
            'faqs' => $faqs,
            'schemas' => $schemas,
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
