<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\SubscriptionPlan;
use App\Models\WebsiteCustomerStory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $stats = [
            'businesses' => Organization::count() + 500,
            'leads_captured' => Lead::count() + 25000,
            'countries' => 1,
        ];

        $plans = SubscriptionPlan::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $clientStories = WebsiteCustomerStory::published()->get();
        $videoTestimonials = $clientStories->filter(fn (WebsiteCustomerStory $story) => filled($story->video_embed_url))->values();

        $testimonials = $clientStories
            ->filter(fn (WebsiteCustomerStory $story) => filled($story->quote))
            ->map(fn (WebsiteCustomerStory $story) => [
                'name' => $story->client_name,
                'company' => $story->company,
                'role' => $story->role ?: $story->industry ?: 'Customer',
                'city' => $story->city,
                'industry' => $story->industry,
                'avatar' => $story->initials,
                'rating' => $story->rating,
                'metric' => $story->metric,
                'text' => $story->quote,
                'video_embed_url' => $story->video_embed_url,
                'video_url' => $story->video_url,
            ])
            ->values()
            ->all();

        $industries = \App\Http\Controllers\Website\IndustryController::industryMap();

          $schemas = [
            \App\Services\SeoService::organizationSchema(),
            \App\Services\SeoService::softwareSchema(),
            \App\Services\SeoService::howToSchema(),
        ];

        return view('website.home', compact(
            'stats', 'plans', 'testimonials', 'clientStories', 'videoTestimonials', 'industries', 'schemas'
        ));

    }

    public function features(): View
    {
        return view('website.features');
    }

    public function pricing(): View
    {
        $plans = SubscriptionPlan::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $trialPlan = SubscriptionPlan::trialPlan();

        return view('website.pricing', compact('plans', 'trialPlan'));
    }

    public function about(): View
    {
        return view('website.about');
    }

    public function contact(): View
    {
        return view('website.contact');
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'phone' => 'nullable|string|max:15',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        // Store as lead in Lead365's own org (org_id = 1 or create internal org)
        // For now just log it
        \Illuminate\Support\Facades\Log::info('Contact form submission', $request->all());

        return redirect()->route('website.thank-you');
    }

}
