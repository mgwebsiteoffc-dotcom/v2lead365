<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\App;
use Illuminate\View\View;

class CityController extends Controller
{
    /**
     * Show city landing page
     */
   public function show(string $slug): View
    {
        // Try database first (super admin managed)
        $seoPage = \App\Models\SeoPage::where('slug', $slug)
            ->where('is_active', true)
            ->first();

        // Fall back to config
        $cities = config('languages.cities');
        $cityConfig = $cities[$slug] ?? null;

        if (!$cityConfig && !$seoPage) {
            abort(404);
        }

        // If managed via super admin, use that data
        if ($seoPage) {
            $seoPage->increment('views_count');
            $cityConfig = array_merge($cityConfig ?? [], $seoPage->page_data ?? []);
        }

        $allIndustries = config('Lead365.industries');
        $cityIndustries = [];
        foreach (($cityConfig['industries'] ?? []) as $key) {
            $cityIndustries[$key] = $allIndustries[$key] ?? ucfirst(str_replace('_', ' ', $key));
        }

        $displayCount = max(rand(50, 200), 50);
        $testimonials = $this->getCityTestimonials($slug, $cityConfig);
        $faqs = $this->getCityFaqs($cityConfig);

        // SEO data
        $metaTitle = $seoPage?->meta_title
            ?? "Best CRM {$cityConfig['name']} | Meta Leads | Lead365";

        $metaDescription = $seoPage?->meta_description
            ?? \App\Support\TrialOffer::text("{$cityConfig['name']} businesses: Stop losing Meta Ad leads. Lead365 CRM auto-syncs Facebook & Instagram leads, manages pipeline, sends WhatsApp auto-replies. Start ₹99 trial.");

        $metaKeywords = "CRM {$cityConfig['name']}, Meta Ads CRM {$cityConfig['name']}, Facebook lead management {$cityConfig['name']}, lead management software {$cityConfig['state']}, WhatsApp CRM India";

        // Schema markup
        $schemas = [
            \App\Services\SeoService::localBusinessSchema($cityConfig['name'], $cityConfig['state']),
            \App\Services\SeoService::faqSchema($faqs),
        ];

        if (!empty($seoPage?->schema_markup)) {
            $schemas[] = $seoPage->schema_markup;
        }

        $breadcrumbs = [
            ['name' => 'Home', 'url' => route('website.home')],
            ['name' => 'Cities', 'url' => route('website.cities')],
            ['name' => "CRM in {$cityConfig['name']}"],
        ];

        $heroText = $seoPage->h1_title
            ?? "{$cityConfig['name']} businesses lose lakhs every year in wasted Meta Ad leads. Lead365 fixes that.";

        return view('website.city', compact(
            'cityConfig', 'cityIndustries', 'displayCount',
            'testimonials', 'faqs', 'slug', 'metaTitle',
            'metaDescription', 'metaKeywords', 'schemas',
            'breadcrumbs', 'heroText', 'seoPage'
        ));
    }
    /**
     * City index — list all cities
     */
    public function index(): View
    {
        $cities = config('languages.cities');
        return view('website.cities-index', compact('cities'));
    }

    /**
     * Get localized text with fallback to English
     */
    protected function getLocalizedText(array $texts, string $lang): string
    {
        if (isset($texts[$lang])) {
            return $texts[$lang];
        }

        if (isset($texts['en'])) {
            return $texts['en'];
        }

        return '';
    }

    /**
     * Get testimonials specific to this city
     */
    protected function getCityTestimonials(string $slug, array $cityConfig): array
    {
        $cityName = $cityConfig['name'];
        $industries = $cityConfig['industries'];
        $lang = $cityConfig['lang'];

        $baseTestimonials = [
            'real_estate' => [
                'name' => 'Rajesh M.',
                'company' => 'Real Estate Business',
                'text' => [
                    'en' => "Lead365 transformed how we handle Meta leads in {$cityName}. Response time went from 6 hours to 5 minutes. We closed 40% more deals.",
                    'hi' => "Lead365 ने {$cityName} में हमारी Meta लीड्स हैंडलिंग को बदल दिया। रिस्पॉन्स टाइम 6 घंटे से 5 मिनट हो गया। हमने 40% ज़्यादा डील्स क्लोज़ की।",
                    'ta' => "Lead365 {$cityName}-ல் Meta லீட்களை நிர்வகிக்கும் முறையை மாற்றியது. பதில் நேரம் 6 மணி நேரத்தில் இருந்து 5 நிமிடமாக குறைந்தது.",
                    'te' => "Lead365 {$cityName}లో Meta లీడ్‌లను నిర్వహించే విధానాన్ని మార్చింది. ప్రతిస్పందన సమయం 6 గంటల నుండి 5 నిమిషాలకు తగ్గింది.",
                    'mr' => "Lead365 ने {$cityName} मध्ये आमच्या Meta लीड्स हाताळणी बदलली. रिस्पॉन्स टाइम 6 तासांवरून 5 मिनिटांवर आला.",
                    'gu' => "Lead365 એ {$cityName} માં Meta લીડ્સ હેન્ડલિંગ બદલી નાખ્યું. રિસ્પોન્સ ટાઈમ 6 કલાકથી 5 મિનિટ થઈ ગયો.",
                    'bn' => "Lead365 {$cityName}-এ Meta লিড পরিচালনার পদ্ধতি পরিবর্তন করেছে। প্রতিক্রিয়া সময় 6 ঘণ্টা থেকে 5 মিনিটে কমেছে।",
                ],
            ],
            'coaching' => [
                'name' => 'Priya S.',
                'company' => 'Education Institute',
                'text' => [
                    'en' => "Our coaching institute in {$cityName} now captures 50+ leads daily from Meta Ads. Lead365 auto-replies save our team hours every day.",
                    'hi' => "{$cityName} में हमारा कोचिंग इंस्टीट्यूट अब Meta Ads से रोज़ 50+ लीड्स कैप्चर करता है। Lead365 ऑटो-रिप्लाई से हमारी टीम के घंटे बचते हैं।",
                    'ta' => "எங்கள் {$cityName} பயிற்சி நிறுவனம் இப்போது Meta Ads-ல் இருந்து தினமும் 50+ லீட்களைப் பிடிக்கிறது.",
                    'te' => "{$cityName}లోని మా కోచింగ్ ఇన్‌స్టిట్యూట్ ఇప్పుడు Meta Ads నుండి రోజూ 50+ లీడ్‌లను క్యాప్చర్ చేస్తుంది.",
                    'mr' => "{$cityName} मधील आमचे कोचिंग इन्स्टिट्यूट आता Meta Ads वरून दररोज 50+ लीड्स कॅप्चर करते.",
                    'gu' => "{$cityName} માં અમારું કોચિંગ ઇન્સ્ટિટ્યૂટ હવે Meta Ads થી રોજ 50+ લીડ્સ કેપ્ચર કરે છે.",
                    'bn' => "{$cityName}-এ আমাদের কোচিং ইনস্টিটিউট এখন Meta Ads থেকে প্রতিদিন 50+ লিড ক্যাপচার করে।",
                ],
            ],
            'healthcare' => [
                'name' => 'Dr. Amit P.',
                'company' => 'Healthcare Clinic',
                'text' => [
                    'en' => "Our clinic in {$cityName} uses Lead365 to manage patient enquiries. The pipeline view makes follow-ups effortless.",
                    'hi' => "{$cityName} में हमारा क्लीनिक मरीज़ की पूछताछ मैनेज करने के लिए Lead365 इस्तेमाल करता है। पाइपलाइन व्यू से फॉलो-अप बहुत आसान हो गए।",
                    'ta' => "எங்கள் {$cityName} மருத்துவமனை நோயாளி விசாரணைகளை நிர்வகிக்க Lead365-ஐ பயன்படுத்துகிறது.",
                    'te' => "{$cityName}లోని మా క్లినిక్ రోగి విచారణలను నిర్వహించడానికి Lead365 ను ఉపయోగిస్తుంది.",
                    'mr' => "{$cityName} मधील आमचे क्लिनिक रुग्णांच्या चौकशी व्यवस्थापनासाठी Lead365 वापरते.",
                    'gu' => "{$cityName} માં અમારું ક્લિનિક દર્દીની પૂછપરછ મેનેજ કરવા Lead365 વાપરે છે.",
                    'bn' => "{$cityName}-এ আমাদের ক্লিনিক রোগীর জিজ্ঞাসা পরিচালনা করতে Lead365 ব্যবহার করে।",
                ],
            ],
            'b2b_services' => [
                'name' => 'Vikram D.',
                'company' => 'B2B Services',
                'text' => [
                    'en' => "Running a B2B business in {$cityName}, Lead365 helps us track every lead from Meta Ads through to closure. Our sales team loves the pipeline view.",
                    'hi' => "{$cityName} में B2B बिज़नेस चलाते हुए, Lead365 हमें Meta Ads से हर लीड को क्लोज़र तक ट्रैक करने में मदद करता है।",
                ],
            ],
            'ecommerce' => [
                'name' => 'Sunita V.',
                'company' => 'D2C Brand',
                'text' => [
                    'en' => "Our D2C brand in {$cityName} reduced Meta ad CPL by 35% using Lead365's Conversions API. Game-changer for our marketing team.",
                    'hi' => "{$cityName} में हमारे D2C ब्रांड ने Lead365 के Conversions API से Meta ad CPL 35% कम किया। हमारी मार्केटिंग टीम के लिए गेम-चेंजर।",
                ],
            ],
        ];

        $testimonials = [];

        foreach (array_slice($industries, 0, 3) as $industry) {
            $base = $baseTestimonials[$industry] ?? $baseTestimonials['real_estate'];

            $textArray = $base['text'];
            $text = $this->getLocalizedText($textArray, $lang);

            $testimonials[] = [
                'name' => $base['name'],
                'company' => $base['company'],
                'city' => $cityName,
                'text' => $text,
                'rating' => 5,
            ];
        }

        return $testimonials;
    }

    /**
     * Get FAQs specific to this city
     */
    protected function getCityFaqs(array $cityConfig): array
    {
        $city = $cityConfig['name'];
        $state = $cityConfig['state'];
        $lang = $cityConfig['lang'];
        $languages = config('languages.supported', []);

        $langName = '';
        if (isset($languages[$lang]) && $lang !== 'en') {
            $langName = $languages[$lang]['native'] ?? '';
        }

        $faqs = [
            [
                'q' => "Is Lead365 available in {$city}?",
                'a' => "Yes! Lead365 works for businesses across {$city} and all of India. Our CRM is cloud-based, so you can access it from anywhere in {$state}.",
            ],
            [
                'q' => "Does Lead365 work with my {$city}-based Meta Ad account?",
                'a' => "Absolutely. Lead365 connects with any Meta (Facebook/Instagram) ad account regardless of location. Just connect your Facebook page and leads sync automatically.",
            ],
            [
                'q' => "Can I try Lead365 for my {$city} business before committing?",
                'a' => \App\Support\TrialOffer::text("Yes! Start with our ₹99 trial — 30 days of full Pro features. No commitment required. Cancel anytime with a full refund within 7 days."),
            ],
        ];

        // Add language-specific FAQ if not English
        if ($lang !== 'en' && $langName !== '') {
            $faqs[] = [
                'q' => "Does Lead365 support {$langName} language?",
                'a' => "Yes! Lead365 supports {$langName} and you can communicate with your leads in any language including {$langName} via WhatsApp and other channels.",
            ];
        }

        $faqs[] = [
            'q' => "How much does Lead365 cost for a {$city} small business?",
            'a' => \App\Support\TrialOffer::text("Start free or try Pro for just ₹99/month for the first month. Regular plans start at ₹799/month — much more affordable than HubSpot or Salesforce."),
        ];

        $faqs[] = [
            'q' => "Which industries in {$city} use Lead365?",
            'a' => "Lead365 is popular with real estate agents, coaching institutes, healthcare clinics, D2C brands, and service businesses across {$city}. Any business running Meta Ads can benefit.",
        ];

        return $faqs;
    }
}
