<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\SubscriptionPlan;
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

        $testimonials = $this->getTestimonials();
        $industries = \App\Http\Controllers\Website\IndustryController::industryMap();

          $schemas = [
            \App\Services\SeoService::organizationSchema(),
            \App\Services\SeoService::softwareSchema(),
            \App\Services\SeoService::howToSchema(),
        ];

        return view('website.home', compact('stats', 'plans', 'testimonials', 'industries', 'schemas'));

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

    protected function getTestimonials(): array
    {
        return [
            [
                'name' => 'Rajesh Malhotra',
                'company' => 'Sharma Properties',
                'role' => 'Founder',
                'city' => 'Mumbai',
                'industry' => 'Real Estate',
                'avatar' => 'RM',
                'rating' => 5,
                'metric' => '4h → 5 mins response, 3X conversion',
                'text' => 'Lead365 reduced our response time from 6 hours to 5 minutes. Our Meta leads no longer go waste. We closed 40% more deals in the first month!',
                'case_url' => '/blog/real-estate-delhi-case-study',
            ],
            [
                'name' => 'Priya Nair',
                'company' => 'EduPro Academy',
                'role' => 'Director',
                'city' => 'Bangalore',
                'industry' => 'Education',
                'avatar' => 'PN',
                'rating' => 5,
                'metric' => '35% higher enrollment rate',
                'text' => 'Before Lead365, our Meta ad leads were scattered across CSV files and WhatsApp groups. Now everything is in one place. Our enrollment rate improved by 35%.',
            ],
            [
                'name' => 'Dr. Amit Patel',
                'company' => 'CareFirst Dental',
                'role' => 'Owner',
                'city' => 'Ahmedabad',
                'industry' => 'Healthcare',
                'avatar' => 'AP',
                'rating' => 5,
                'metric' => '15-20 extra leads per week',
                'text' => 'The exit popup on our website captures 15-20 extra leads per week. Setup was dead simple — just copy-paste one line of code!',
            ],
            [
                'name' => 'Sunita Sharma',
                'company' => 'FitZone Gym',
                'role' => 'Manager',
                'city' => 'Delhi',
                'industry' => 'Fitness',
                'avatar' => 'SS',
                'rating' => 5,
                'metric' => 'Conversion up 14 points in one month',
                'text' => 'The WhatsApp auto-reply feature is a game-changer. Leads get an instant response even at 2 AM. Our trial-to-membership conversion went from 18% to 32%.',
            ],
            [
                'name' => 'Vikram Desai',
                'company' => 'Desai Interiors',
                'role' => 'Founder',
                'city' => 'Pune',
                'industry' => 'Home Services',
                'avatar' => 'VD',
                'rating' => 5,
                'metric' => 'CPL cut from ₹280 to ₹165',
                'text' => 'I run Meta ads for my interior design business. Lead365 + Conversions API helped reduce my cost per lead from ₹280 to ₹165. Best ₹799/month I\'ve ever spent.',
            ],
        ];
    }
}