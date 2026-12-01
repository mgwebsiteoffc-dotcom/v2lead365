<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Services\SeoService;
use Illuminate\View\View;

class IndustryController extends Controller
{
    public static function industryMap(): array
    {
        return [
            'real_estate' => [
                'label' => 'Real Estate',
                'icon' => 'home',
                'hero' => 'Convert more property enquiries from Meta and website leads.',
                'subtitle' => 'Lead365 helps real estate teams track enquiries, schedule site visits, and close deals faster.',
                'description' => 'Capture Facebook and Instagram leads in one CRM, auto-assign follow-ups, and move prospects through a property-focused pipeline with reminders, WhatsApp replies, and booking tracking.',
                'features' => [
                    ['title' => 'Property enquiry pipeline', 'description' => 'Manage leads from New Enquiry → Site Visit → Negotiation → Booking.'],
                    ['title' => 'Site visit reminders', 'description' => 'Send WhatsApp and SMS reminders so buyers show up on time.'],
                    ['title' => 'Lead scoring for hot prospects', 'description' => 'See which leads are ready for a call, follow-up, or finance discussion.'],
                ],
                'cta_text' => 'Start Your Real Estate Trial',
                'meta_description' => 'Lead365 CRM for Real Estate businesses in India. Capture Meta leads, schedule site visits, and convert property enquiries faster.',
            ],
            'coaching' => [
                'label' => 'Education / Coaching',
                'icon' => 'graduation-cap',
                'hero' => 'Turn student enquiries into admissions with fast follow-up.',
                'subtitle' => 'Track leads from ad click to trial class and admission in one simple CRM.',
                'description' => 'Lead365 helps coaching centres and education brands manage enquiries, schedule demos, and nurture students with automated reminders and pipeline stages built for enrolment.',
                'features' => [
                    ['title' => 'Demo scheduling engine', 'description' => 'Book demo classes, send reminders, and keep every enquiry moving.'],
                    ['title' => 'Student follow-up workflows', 'description' => 'Auto-reply to inbound leads and assign counsellors instantly.'],
                    ['title' => 'Admission pipeline', 'description' => 'Visualize leads through Demo Booked, Interested, Fee Discussion, and Enrolled stages.'],
                ],
                'cta_text' => 'Start Your Coaching Trial',
                'meta_description' => 'Lead365 CRM for coaching and education businesses in India. Capture Meta leads, book demos, and improve admission follow-up.',
            ],
            'healthcare' => [
                'label' => 'Healthcare',
                'icon' => 'heart-pulse',
                'hero' => 'Capture patient leads and book appointments without losing any enquiries.',
                'subtitle' => 'Manage clinic and healthcare campaigns with a patient-focused CRM pipeline.',
                'description' => 'Lead365 syncs Meta leads, website forms, and WhatsApp enquiries into one dashboard so clinics can convert more appointments, reduce no-shows, and provide faster care.',
                'features' => [
                    ['title' => 'Appointment-ready pipeline', 'description' => 'Track leads from New Patient Lead → Appointment Booked → Visit → Treatment.'],
                    ['title' => 'Auto follow-up messages', 'description' => 'Remind patients of appointments and collect patient details automatically.'],
                    ['title' => 'Clinic team coordination', 'description' => 'Share lead details with the front desk, doctors, and coordinator in one CRM.'],
                ],
                'cta_text' => 'Start Your Healthcare Trial',
                'meta_description' => 'Lead365 CRM for healthcare and clinics in India. Book more patient appointments, reduce no-shows, and manage care follow-up.',
            ],
            'ecommerce' => [
                'label' => 'D2C / E-commerce',
                'icon' => 'shopping-bag',
                'hero' => 'Turn Meta ad leads into repeat buyers with fast action.',
                'subtitle' => 'Keep order enquiries, coupon requests, and product questions in one sales pipeline.',
                'description' => 'Lead365 captures e-commerce leads from ads and website popups, automates rapid responses, and helps your sales team close more orders with less manual work.',
                'features' => [
                    ['title' => 'Lead-to-order pipeline', 'description' => 'Move leads from New Order Inquiry → Contacted → Interested → Order Placed.'],
                    ['title' => 'WhatsApp automation', 'description' => 'Reply quickly with pricing, shipping, and offer details without switching apps.'],
                    ['title' => 'Conversion insights', 'description' => 'See which lead sources, campaigns and products are driving sales.'],
                ],
                'cta_text' => 'Start Your E-commerce Trial',
                'meta_description' => 'Lead365 CRM for D2C and e-commerce brands in India. Capture ad enquiries, automate replies, and convert more buyers.',
            ],
            'b2b_services' => [
                'label' => 'B2B Services',
                'icon' => 'briefcase',
                'hero' => 'Move service enquiries from discovery call to proposal to signed deal.',
                'subtitle' => 'Keep every B2B lead, meeting, and proposal in one reliable CRM pipeline.',
                'description' => 'Lead365 helps B2B consultancies, agencies, and service firms track leads, schedule discovery calls, manage proposals, and close deals faster with Meta campaign leads in one place.',
                'features' => [
                    ['title' => 'Discovery call pipeline', 'description' => 'Track leads through Discovery, Proposal Sent, Negotiation, and Contract Signed.'],
                    ['title' => 'Proposal reminders', 'description' => 'Automatically follow up on quotes, proposals, and payment reminders.'],
                    ['title' => 'Team assignment', 'description' => 'Assign leads to account managers, sales reps, or delivery owners quickly.'],
                ],
                'cta_text' => 'Start Your B2B Trial',
                'meta_description' => 'Lead365 CRM for B2B service businesses in India. Track enquiries, proposals, and sales with a pipeline built for services.',
            ],
        ];
    }

    public function index(): View
    {
        $industries = self::industryMap();
        $breadcrumbs = [
            ['name' => 'Home', 'url' => route('website.home')],
            ['name' => 'Industries', 'url' => route('website.industries')],
        ];
        $faqs = [
            [
                'q' => 'Which industries does Lead365 support?',
                'a' => 'Lead365 is built for Real Estate, Education / Coaching, Healthcare, D2C / E-commerce, B2B Services and other service businesses.',
            ],
            [
                'q' => 'Can I jump directly to the page for my industry?',
                'a' => 'Yes. Each industry card links to a dedicated page with tailored workflows, examples, and results for that business type.',
            ],
            [
                'q' => 'Do I need a credit card to start?',
                'a' => \App\Support\TrialOffer::text('No. You can begin the ₹99 trial without a long-term commitment and test the CRM with your first Meta leads.'),
            ],
        ];

        $schemas = [
            SeoService::organizationSchema(),
            SeoService::softwareSchema(),
            SeoService::faqSchema($faqs),
        ];

        return view('website.industries', compact('industries', 'breadcrumbs', 'schemas', 'faqs'));
    }

    public function show(string $industry): View
    {
        $industries = self::industryMap();

        if (!isset($industries[$industry])) {
            abort(404);
        }

        $industryData = $industries[$industry];
        $breadcrumbs = [
            ['name' => 'Home', 'url' => route('website.home')],
            ['name' => 'Industries', 'url' => route('website.industries')],
            ['name' => $industryData['label'], 'url' => route('website.industry', $industry)],
        ];

        $faqs = [
            [
                'q' => "How does Lead365 help {$industryData['label']} businesses?",
                'a' => "Lead365 captures Meta ad leads, web leads, and WhatsApp enquiries into a single pipeline built for {$industryData['label']} workflows.",
            ],
            [
                'q' => 'Can I start a trial and set up the system in a few minutes?',
                'a' => \App\Support\TrialOffer::text('Yes. Lead365 offers a fast ₹99 trial and a guided setup path so your team can start tracking leads and follow-ups within 15 minutes.'),
            ],
            [
                'q' => 'Will Lead365 work with my existing sales process?',
                'a' => 'Yes. Lead365 lets you customize stages, add reminders, assign leads, and use industry-specific templates while still matching your current sales workflow.',
            ],
        ];

        $schemas = [
            SeoService::organizationSchema(),
            SeoService::softwareSchema(),
            SeoService::faqSchema($faqs),
        ];

        return view('website.industry', [
            'industryKey' => $industry,
            'industry' => $industryData,
            'industries' => $industries,
            'breadcrumbs' => $breadcrumbs,
            'schemas' => $schemas,
            'faqs' => $faqs,
        ]);
    }
}
