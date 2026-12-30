<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\CaptchaController;
use App\Http\Controllers\Auth\OnboardingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\HotLeadController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadImportController;
use App\Http\Controllers\MetaController;
use App\Http\Controllers\MetaWebhookController;
use App\Http\Controllers\GoogleAdsWebhookController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PipelineController;
use App\Http\Controllers\WidgetController;
use App\Http\Controllers\WhatsappClickLinkController;
use App\Http\Controllers\UtmTrackerController;
use App\Http\Controllers\WhatsappAdCampaignController;
use App\Http\Controllers\WhatsappBusinessController;
use App\Http\Controllers\WhatsappFlowController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\FollowUpSequenceController;
use App\Http\Controllers\CallIntelligenceController;
use App\Http\Controllers\Public\ReferralRedirectController;
use App\Http\Controllers\Public\WhatsappClickRedirectController;
use App\Http\Controllers\Website\HomeController;
use App\Http\Controllers\Website\IndustryController;
use App\Http\Controllers\Website\TrialController;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Public Marketing Website
|--------------------------------------------------------------------------
*/

// Tracked WhatsApp click-to-chat links (public redirect, attribution is matched from the first inbound message)
Route::get('/wa/{slug}', WhatsappClickRedirectController::class)->name('whatsapp-click.redirect');
// Referral links (lead365.in/r/CODE) → counted, then forwarded to the workspace's WhatsApp with the code prefilled.
Route::get('/r/{code}', ReferralRedirectController::class)->name('referral.redirect');
// Customer returns here after paying a booking token on the Razorpay hosted page.
Route::get('/bookings/payment-thanks', [BookingController::class, 'paymentThanks'])->name('bookings.payment-thanks');

// Language switcher
Route::get('/lang/{locale}', function (string $locale) {
    $supported = array_keys(config('languages.supported', []));
    if (in_array($locale, $supported)) {
        session(['locale' => $locale]);
    }
    return back();
})->name('website.set-language');

// City landing pages
Route::get('/crm/{slug}', [App\Http\Controllers\Website\CityController::class, 'show'])->name('website.city');
Route::get('/cities', [App\Http\Controllers\Website\CityController::class, 'index'])->name('website.cities');

// Sitemap & Robots
Route::get('/sitemap.xml', [App\Http\Controllers\Website\SitemapController::class, 'index'])->name('sitemap');
Route::get('/robots.txt', [App\Http\Controllers\Website\SitemapController::class, 'robots']);
Route::get('/llms.txt', [App\Http\Controllers\Website\SitemapController::class, 'llmsTxt']);

Route::get('/captcha/image', [CaptchaController::class, 'image'])->name('captcha.image');

// Blog
Route::get('/blog', [App\Http\Controllers\Website\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/category/{slug}', [App\Http\Controllers\Website\BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/{slug}', [App\Http\Controllers\Website\BlogController::class, 'show'])->name('blog.show');

Route::get('/', [App\Http\Controllers\Website\HomeController::class, 'index'])->name('website.home');
Route::get('/features', [App\Http\Controllers\Website\FeatureController::class, 'index'])->name('website.features');
Route::get('/features/{feature}', [App\Http\Controllers\Website\FeatureController::class, 'show'])->name('website.feature');
Route::get('/pricing', [App\Http\Controllers\Website\HomeController::class, 'pricing'])->name('website.pricing');
Route::get('/industries', [App\Http\Controllers\Website\IndustryController::class, 'index'])->name('website.industries');
Route::get('/industries/{industry}', [App\Http\Controllers\Website\IndustryController::class, 'show'])->name('website.industry');
Route::get('/use-cases', [App\Http\Controllers\Website\MarketingPagesController::class, 'useCases'])->name('website.use-cases');
Route::get('/free-tools', [App\Http\Controllers\Website\FreeToolController::class, 'index'])->name('website.free-tools.index');
Route::get('/free-tools/{tool}', [App\Http\Controllers\Website\FreeToolController::class, 'show'])->name('website.free-tools.show');
Route::get('/whatsapp-automations', [App\Http\Controllers\Website\MarketingPagesController::class, 'whatsappAutomations'])->name('website.whatsapp-automations.index');
Route::get('/whatsapp-automations/{automation}', [App\Http\Controllers\Website\MarketingPagesController::class, 'whatsappAutomation'])->name('website.whatsapp-automations.show');
Route::get('/reviews', [App\Http\Controllers\Website\MarketingPagesController::class, 'reviews'])->name('website.reviews');
Route::get('/careers', [App\Http\Controllers\Website\MarketingPagesController::class, 'careers'])->name('website.careers');

// Public job application pages shared by small businesses from Hiring (no login required)
Route::middleware('throttle:12,1')->group(function () {
    Route::get('/apply/{uuid}', [App\Http\Controllers\Hiring\PublicJobController::class, 'applyForm'])->name('hiring.apply');
    Route::post('/apply/{uuid}', [App\Http\Controllers\Hiring\PublicJobController::class, 'apply'])->name('hiring.apply.submit');
});
Route::get('/help', [App\Http\Controllers\Website\MarketingPagesController::class, 'help'])->name('website.help');
Route::get('/about', [App\Http\Controllers\Website\HomeController::class, 'about'])->name('website.about');
Route::get('/contact', [App\Http\Controllers\Website\HomeController::class, 'contact'])->name('website.contact');
Route::post('/contact', [App\Http\Controllers\Website\HomeController::class, 'submitContact'])->name('website.contact.submit');

Route::view('/thank-you', 'website.thank-you')->name('website.thank-you');

// Trial Signup
Route::get('/start-trial', [App\Http\Controllers\Website\TrialController::class, 'showForm'])->name('website.trial');
Route::post('/start-trial', [App\Http\Controllers\Website\TrialController::class, 'processStep1'])->name('website.trial.step1');
Route::get('/start-trial/payment', [App\Http\Controllers\Website\TrialController::class, 'showPayment'])->name('website.trial.payment');
Route::post('/start-trial/verify', [App\Http\Controllers\Website\TrialController::class, 'verifyPayment'])->name('website.trial.verify');
Route::get('/start-trial/success', [App\Http\Controllers\Website\TrialController::class, 'success'])->name('website.trial.success');

// Legal
Route::get('/terms', fn() => view('website.legal.terms'))->name('website.terms');
Route::get('/privacy', fn() => view('website.legal.privacy'))->name('website.privacy');
Route::get('/refund', fn() => view('website.legal.refund'))->name('website.refund');


// Home
// Route::get('/', fn() => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'))->name('home');

// Meta Webhook (Public - No Auth, No CSRF)
Route::match(['get', 'post'], '/webhook/meta', [MetaWebhookController::class, 'handle'])
    ->name('meta.webhook')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// Google Ads lead form webhook (Public - key verified in controller, No CSRF)
Route::post('/webhook/google-ads/{token}', [GoogleAdsWebhookController::class, 'handle'])
    ->name('google-ads.webhook')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// Property portal lead webhooks, e.g. MagicBricks, JustDial (Public - token + secret verified in controller, No CSRF)
Route::match(['get', 'post'], '/webhook/portal/{portal}/{token}', [App\Http\Controllers\PortalWebhookController::class, 'handle'])
    ->name('portal.webhook')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// Public Forms
Route::prefix('f')->group(function () {
    Route::get('/{slug}', [App\Http\Controllers\Public\PublicFormController::class, 'show'])->name('public.forms.show');
    Route::post('/{slug}/submit', [App\Http\Controllers\Public\PublicFormController::class, 'submit'])->name('public.forms.submit');
});

// Public Widgets
Route::prefix('w')->group(function () {
    Route::get('/s/{embedKey}.js', [App\Http\Controllers\Public\PublicWidgetController::class, 'script'])->name('public.widget.script');
    Route::post('/{embedKey}/submit', [App\Http\Controllers\Public\PublicWidgetController::class, 'submit'])->name('public.widget.submit');
    Route::post('/{embedKey}/impression', [App\Http\Controllers\Public\PublicWidgetController::class, 'impression'])->name('public.widget.impression');
});

// *
// |--------------------------------------------------------------------------
// | CORS Preflight Routes (OPTIONS)
// |--------------------------------------------------------------------------
// | Browsers send OPTIONS before POST from different origins
// |--------------------------------------------------------------------------
// */
Route::options('/w/{embedKey}/submit', function () {
    return response('', 204);
});
Route::options('/w/{embedKey}/impression', function () {
    return response('', 204);
});
Route::options('/f/{slug}/submit', function () {
    return response('', 204);
});

// Call Webhooks
Route::prefix('webhook/calls')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])->group(function () {
    Route::post('/exotel', [App\Http\Controllers\CallWebhookController::class, 'exotel'])->name('calls.webhook.exotel');
    Route::post('/knowlarity', [App\Http\Controllers\CallWebhookController::class, 'knowlarity'])->name('calls.webhook.knowlarity');
    Route::post('/mcube', [App\Http\Controllers\CallWebhookController::class, 'mcube'])->name('calls.webhook.mcube');
    Route::post('/generic', [App\Http\Controllers\CallWebhookController::class, 'generic'])->name('calls.webhook.generic');
});

Route::post('/webhook/razorpay', [App\Http\Controllers\BillingController::class, 'webhook'])
    ->name('billing.webhook')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

// Whatify delivery status (WhatsApp automation wallet billing)
Route::post('/webhook/whatify-delivery', [App\Http\Controllers\WhatifyDeliveryWebhookController::class, 'handle'])
    ->name('whatify.delivery-webhook')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);


// Auth (Guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login/send-otp', [AuthController::class, 'sendOtp'])->name('auth.send-otp');
    Route::post('/login/password', [AuthController::class, 'loginWithPassword'])->name('auth.login-password');
    Route::view('/forgot-password', 'auth.forgot-password')->name('website.forgot-password');
    Route::get('/verify-otp', [AuthController::class, 'showVerifyOtp'])->name('auth.verify-otp.form');
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->name('auth.verify-otp');
    Route::post('/resend-otp', [AuthController::class, 'resendOtp'])->name('auth.resend-otp');
});

// Onboarding wizard: business profile → industry → plan → WhatsApp (optional)
Route::middleware('auth')->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'index'])->name('onboarding.index');
    Route::post('/onboarding/business-profile', [OnboardingController::class, 'saveBusinessProfile'])->name('onboarding.business-profile');
    Route::post('/onboarding/industry', [OnboardingController::class, 'saveIndustry'])->name('onboarding.industry');
    Route::post('/onboarding/plan', [OnboardingController::class, 'savePlan'])->name('onboarding.plan');
    Route::post('/onboarding/plan/skip', [OnboardingController::class, 'skipPlan'])->name('onboarding.skip-plan');
    Route::post('/onboarding/whatsapp/skip', [OnboardingController::class, 'skipWhatsApp'])->name('onboarding.skip-whatsapp');
    // Meta is connected later from Integrations; keep old step URLs from breaking.
    Route::redirect('/onboarding/connect-meta', '/onboarding/complete');
    Route::redirect('/onboarding/skip-meta', '/onboarding/complete');
    Route::get('/onboarding/complete', [OnboardingController::class, 'completeOnboarding'])->name('onboarding.complete');
    Route::post('/onboarding/finish', [OnboardingController::class, 'finish'])->name('onboarding.finish');
    Route::post('/onboarding', [OnboardingController::class, 'finish'])->name('onboarding.store');
});

// Authenticated & Onboarded
Route::middleware(['auth', 'onboarded', 'org.active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::view('/plan-expired', 'errors.plan-expired')->name('plan.expired');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::patch('/dashboard/modules/{module}', [DashboardController::class, 'toggleModule'])->name('dashboard.modules.toggle');
    Route::post('/dashboard/modules', [DashboardController::class, 'pinModules'])->name('dashboard.modules.pin');
    Route::post('/dashboard/industry', [DashboardController::class, 'applyIndustry'])->name('dashboard.industry');

    // Leads
    Route::middleware('module:leads')->group(function () {
    // Hot leads queue — declared before the resource so /leads/hot is not read as /leads/{lead}
    Route::get('/leads/hot', [HotLeadController::class, 'index'])->name('leads.hot');
    Route::post('/leads/{lead}/hot/draft', [HotLeadController::class, 'draft'])->name('leads.hot.draft');
    Route::post('/leads/{lead}/hot/reply', [HotLeadController::class, 'reply'])->name('leads.hot.reply');
    Route::patch('/leads/{lead}/hot/stage', [HotLeadController::class, 'stage'])->name('leads.hot.stage');

    Route::resource('leads', LeadController::class);
    Route::post('/leads/bulk-action', [LeadController::class, 'bulkAction'])->name('leads.bulk-action');
    Route::post('/leads/{lead}/note', [LeadController::class, 'addNote'])->name('leads.add-note');
    Route::patch('/leads/{lead}/stage', [LeadController::class, 'updateStage'])->name('leads.update-stage');
    Route::patch('/leads/{lead}/assign', [LeadController::class, 'assign'])->name('leads.assign');
    Route::get('/leads-export', [LeadController::class, 'export'])->middleware(['role:admin,manager', 'module:leads'])->name('leads.export');
    });

    // Reps (agents) mark themselves busy / available for hot leads.
    Route::post('/my-availability', [App\Http\Controllers\SpeedToLeadController::class, 'availability'])->name('my-availability');

    // AI Agent — qualification settings (prototype V3) + intent signals
    Route::middleware(['role:admin,manager', 'module:ai-qualification'])->group(function () {
        Route::get('/ai-qualification', [App\Http\Controllers\AiQualificationController::class, 'index'])->name('ai-qualification.index');
        Route::put('/ai-qualification', [App\Http\Controllers\AiQualificationController::class, 'update'])->name('ai-qualification.update');
        Route::post('/ai-qualification/questions', [App\Http\Controllers\AiQualificationController::class, 'storeQuestion'])->name('ai-qualification.questions.store');
        Route::delete('/ai-qualification/questions/{question}', [App\Http\Controllers\AiQualificationController::class, 'destroyQuestion'])->name('ai-qualification.questions.destroy');
        Route::post('/ai-qualification/starter/{starter}', [App\Http\Controllers\AiQualificationController::class, 'applyStarter'])->name('ai-qualification.starter');
        Route::post('/ai-qualification/sources', [App\Http\Controllers\AiQualificationController::class, 'storeSource'])->name('ai-qualification.sources.store');
        Route::post('/ai-qualification/sources/{source}/retry', [App\Http\Controllers\AiQualificationController::class, 'retrySource'])->name('ai-qualification.sources.retry');
        Route::delete('/ai-qualification/sources/{source}', [App\Http\Controllers\AiQualificationController::class, 'destroySource'])->name('ai-qualification.sources.destroy');
        Route::post('/ai-qualification/simulate', [App\Http\Controllers\AiQualificationController::class, 'simulate'])->name('ai-qualification.simulate');
    });

    Route::middleware(['role:admin,manager', 'module:ads-doctor'])->group(function () {
        Route::get('/ads-doctor', [App\Http\Controllers\AdsDoctorController::class, 'index'])->name('ads-doctor.index');
        Route::post('/ads-doctor/check', [App\Http\Controllers\AdsDoctorController::class, 'runCheck'])->name('ads-doctor.check');
        Route::post('/ads-doctor/rescreen', [App\Http\Controllers\AdsDoctorController::class, 'rescreen'])->name('ads-doctor.rescreen');
        Route::put('/ads-doctor/settings', [App\Http\Controllers\AdsDoctorController::class, 'updateSettings'])->name('ads-doctor.settings');
        Route::post('/ads-doctor/audiences/{audience}/toggle', [App\Http\Controllers\AdsDoctorController::class, 'toggleAudience'])->name('ads-doctor.audiences.toggle');
        Route::post('/ads-doctor/audiences/sync', [App\Http\Controllers\AdsDoctorController::class, 'syncAudiences'])->name('ads-doctor.audiences.sync');
        Route::post('/ads-doctor/report', [App\Http\Controllers\AdsDoctorController::class, 'generateReport'])->name('ads-doctor.report');
        Route::post('/ads-doctor/report/{report}/apply/{index}', [App\Http\Controllers\AdsDoctorController::class, 'applyFix'])->name('ads-doctor.report.apply');
    });

    Route::middleware(['role:admin,manager', 'module:speed-to-lead'])->group(function () {
        Route::get('/speed-to-lead', [App\Http\Controllers\SpeedToLeadController::class, 'index'])->name('speed-to-lead.index');
        Route::put('/speed-to-lead', [App\Http\Controllers\SpeedToLeadController::class, 'updateSettings'])->name('speed-to-lead.update');
        Route::post('/speed-to-lead/rules', [App\Http\Controllers\SpeedToLeadController::class, 'storeRule'])->name('speed-to-lead.rules.store');
        Route::delete('/speed-to-lead/rules/{rule}', [App\Http\Controllers\SpeedToLeadController::class, 'destroyRule'])->name('speed-to-lead.rules.destroy');
        Route::post('/speed-to-lead/availability', [App\Http\Controllers\SpeedToLeadController::class, 'availability'])->name('speed-to-lead.availability');
        Route::post('/speed-to-lead/simulate', [App\Http\Controllers\SpeedToLeadController::class, 'simulate'])->name('speed-to-lead.simulate');
        Route::get('/speed-to-lead/events/{event}/status', [App\Http\Controllers\SpeedToLeadController::class, 'status'])->name('speed-to-lead.events.status');
        Route::post('/speed-to-lead/events/{event}/resolve', [App\Http\Controllers\SpeedToLeadController::class, 'simulateResolve'])->name('speed-to-lead.events.resolve');
    });

    Route::middleware(['role:admin,manager', 'module:intent-signals'])->group(function () {
        Route::get('/intent-signals', [App\Http\Controllers\IntentSignalController::class, 'index'])->name('intent-signals.index');
        Route::put('/intent-signals/rules', [App\Http\Controllers\IntentSignalController::class, 'updateRules'])->name('intent-signals.rules.update');
        Route::post('/intent-signals/simulate', [App\Http\Controllers\IntentSignalController::class, 'simulate'])->name('intent-signals.simulate');
        Route::post('/intent-signals/rules', [App\Http\Controllers\IntentSignalController::class, 'storeRule'])->name('intent-signals.rules.store');
        Route::delete('/intent-signals/rules/{rule}', [App\Http\Controllers\IntentSignalController::class, 'destroyRule'])->name('intent-signals.rules.destroy');
    });

    // Import
    Route::middleware(['role:admin,manager', 'module:leads'])->group(function () {
        Route::get('/import', [LeadImportController::class, 'show'])->name('leads.import');
        Route::post('/import', [LeadImportController::class, 'process'])->name('leads.import.process');
        Route::get('/import/template', [LeadImportController::class, 'downloadTemplate'])->name('leads.import.template');
    });

    // Pipeline
    Route::middleware('module:pipeline')->group(function () {
    Route::get('/pipeline', [PipelineController::class, 'index'])->name('pipeline.index');
    Route::post('/pipeline/move-lead', [PipelineController::class, 'moveLead'])->name('pipeline.move-lead');
    Route::get('/pipeline/stage-cards/{stage}', [PipelineController::class, 'stageCards'])->name('pipeline.stage-cards');
    Route::get('/pipeline/lead-card/{lead}', [PipelineController::class, 'getLeadCard'])->name('pipeline.lead-card');
    Route::middleware(['role:admin,manager', 'module:pipeline'])->group(function () {
        Route::get('/pipeline/stages', [PipelineController::class, 'stages'])->name('pipeline.stages');
        Route::post('/pipeline/stages', [PipelineController::class, 'addStage'])->name('pipeline.stages.add');
        Route::put('/pipeline/stages/{stage}', [PipelineController::class, 'updateStage'])->name('pipeline.stages.update');
        Route::delete('/pipeline/stages/{stage}', [PipelineController::class, 'deleteStage'])->name('pipeline.stages.delete');
        Route::post('/pipeline/stages/reorder', [PipelineController::class, 'reorderStages'])->name('pipeline.stages.reorder');
    });
    });

    // Forms
    Route::middleware(['role:admin,manager', 'module:forms'])->group(function () {
        Route::resource('forms', FormController::class);
        Route::patch('/forms/{form}/toggle', [FormController::class, 'toggleStatus'])->name('forms.toggle');
    });

    // Widgets
    Route::middleware(['role:admin,manager', 'module:widgets'])->group(function () {
        Route::resource('widgets', WidgetController::class);
        Route::patch('/widgets/{widget}/toggle', [WidgetController::class, 'toggleStatus'])->name('widgets.toggle');
    });

    // WhatsApp click-to-ads link builder (links and clicks are scoped to the current organization)
    Route::middleware(['role:admin,manager', 'module:click-links'])->group(function () {
        Route::get('/whatsapp-click-links', [WhatsappClickLinkController::class, 'index'])->name('whatsapp-click-links.index');
        Route::post('/whatsapp-click-links', [WhatsappClickLinkController::class, 'store'])->name('whatsapp-click-links.store');
        Route::patch('/whatsapp-click-links/{link}/toggle', [WhatsappClickLinkController::class, 'toggle'])->name('whatsapp-click-links.toggle');
        Route::delete('/whatsapp-click-links/{link}', [WhatsappClickLinkController::class, 'destroy'])->name('whatsapp-click-links.destroy');
    });

    // UTM attribution report: which source / medium / campaign brings leads and revenue
    Route::middleware(['role:admin,manager', 'module:utm'])->group(function () {
        Route::get('/reports/utm', [UtmTrackerController::class, 'index'])->name('utm-tracker.index');
    });

    // WhatsApp campaign builder: click-to-WhatsApp ads created, published and monitored from the dashboard.
    // Paid add-on (₹1,999/month): workspaces without it see a restricted screen and can request it.
    Route::middleware(['role:admin,manager', 'module:whatsapp-ads'])->group(function () {
        Route::post('/whatsapp/ads/request-addon', [WhatsappAdCampaignController::class, 'requestAddon'])->middleware('role:admin')->name('whatsapp-ads.request-addon');

        Route::middleware('addon:whatsapp_ads')->group(function () {
        Route::get('/whatsapp/ads', [WhatsappAdCampaignController::class, 'index'])->name('whatsapp-ads.index');
        // Campaign builder extras: Meta targeting search (interests, cities, pin codes) + saved audiences
        Route::get('/whatsapp/ads/targeting-search', [WhatsappAdCampaignController::class, 'searchTargeting'])->name('whatsapp-ads.targeting-search');
        Route::post('/whatsapp/ads/audiences', [WhatsappAdCampaignController::class, 'storeAudience'])->name('whatsapp-ads.audiences.store');
        Route::delete('/whatsapp/ads/audiences/{key}', [WhatsappAdCampaignController::class, 'destroyAudience'])->name('whatsapp-ads.audiences.destroy');
        Route::get('/whatsapp/ads/create', [WhatsappAdCampaignController::class, 'create'])->name('whatsapp-ads.create');
        Route::post('/whatsapp/ads', [WhatsappAdCampaignController::class, 'store'])->name('whatsapp-ads.store');
        Route::post('/whatsapp/ads/sync', [WhatsappAdCampaignController::class, 'syncAll'])->name('whatsapp-ads.sync-all');
        Route::post('/whatsapp/ads/ai/copy', [WhatsappAdCampaignController::class, 'aiCopy'])->name('whatsapp-ads.ai.copy');
        Route::post('/whatsapp/ads/ai/image', [WhatsappAdCampaignController::class, 'aiImage'])->name('whatsapp-ads.ai.image');
        Route::post('/whatsapp/ads/upload', [WhatsappAdCampaignController::class, 'upload'])->name('whatsapp-ads.upload');
        Route::post('/whatsapp/ads/{campaign}/publish', [WhatsappAdCampaignController::class, 'publish'])->name('whatsapp-ads.publish');
        Route::post('/whatsapp/ads/{campaign}/sync', [WhatsappAdCampaignController::class, 'sync'])->name('whatsapp-ads.sync');
        Route::post('/whatsapp/ads/{campaign}/status', [WhatsappAdCampaignController::class, 'setStatus'])->name('whatsapp-ads.status');
        Route::delete('/whatsapp/ads/{campaign}', [WhatsappAdCampaignController::class, 'destroy'])->name('whatsapp-ads.destroy');
        });
    });

    // WhatsApp Business number (WABA): the organisation's own Cloud API number, found via the
    // Facebook Page login or Meta Embedded Signup; registered + subscribed to webhooks
    Route::middleware(['role:admin,manager', 'module:whatsapp-lead-capture'])->group(function () {
        Route::get('/whatsapp/business', [WhatsappBusinessController::class, 'index'])->name('whatsapp-business.index');
        Route::post('/whatsapp/business/sync', [WhatsappBusinessController::class, 'sync'])->name('whatsapp-business.sync');
        Route::get('/whatsapp/business/embedded-signup', [WhatsappBusinessController::class, 'embeddedSignup'])->name('whatsapp-business.embedded-signup');
        Route::post('/whatsapp/business/embedded-signup/callback', [WhatsappBusinessController::class, 'embeddedSignupCallback'])->name('whatsapp-business.embedded-signup.callback');
        Route::post('/whatsapp/business/{account}/retry', [WhatsappBusinessController::class, 'retry'])->name('whatsapp-business.retry');
        Route::post('/whatsapp/business/{account}/primary', [WhatsappBusinessController::class, 'primary'])->name('whatsapp-business.primary');
        Route::post('/whatsapp/business/{account}/disconnect', [WhatsappBusinessController::class, 'disconnect'])->name('whatsapp-business.disconnect');
        // Manual connect (ids from Meta Business Suite → WhatsApp Manager) + business profile
        Route::get('/whatsapp/business/manual', [WhatsappBusinessController::class, 'manual'])->name('whatsapp-business.manual');
        Route::post('/whatsapp/business/manual', [WhatsappBusinessController::class, 'storeManual'])->name('whatsapp-business.store-manual');
        Route::get('/whatsapp/business/{account}/profile', [WhatsappBusinessController::class, 'profile'])->name('whatsapp-business.profile');
        Route::post('/whatsapp/business/{account}/profile', [WhatsappBusinessController::class, 'updateProfile'])->name('whatsapp-business.profile.update');
    });

    // WhatsApp Flows (prototype V3): native Meta forms inside the chat — visual builder,
    // starter template library (EMI calculator, visit booking, price configurator…), publish,
    // test send and response inbox. Responses land via the Meta webhook (nfm_reply).
    Route::middleware(['role:admin,manager', 'module:whatsapp-flows'])->prefix('whatsapp/flows')->name('whatsapp.flows.')->group(function () {
        Route::get('/', [WhatsappFlowController::class, 'index'])->name('index');
        Route::post('/sync', [WhatsappFlowController::class, 'syncAll'])->name('syncAll');
        Route::post('/use-template', [WhatsappFlowController::class, 'useTemplate'])->name('useTemplate');
        Route::get('/create', [WhatsappFlowController::class, 'create'])->name('create');
        Route::post('/', [WhatsappFlowController::class, 'store'])->name('store');
        Route::post('/{account}/sync', [WhatsappFlowController::class, 'syncAccount'])->name('syncAccount');
        Route::get('/{flow}', [WhatsappFlowController::class, 'show'])->name('show')->whereNumber('flow');
        Route::get('/{flow}/edit', [WhatsappFlowController::class, 'edit'])->name('edit');
        Route::put('/{flow}', [WhatsappFlowController::class, 'update'])->name('update');
        Route::post('/{flow}/publish', [WhatsappFlowController::class, 'publish'])->name('publish');
        Route::post('/{flow}/deprecate', [WhatsappFlowController::class, 'deprecate'])->name('deprecate');
        Route::post('/{flow}/send-test', [WhatsappFlowController::class, 'sendTest'])->name('sendTest');
        Route::post('/{flow}/duplicate', [WhatsappFlowController::class, 'duplicateEditable'])->name('duplicateEditable');
    });

    // Bookings, EMI & Payments + Referral engine (prototype V3): one-tap slots, reminders,
    // no-show recovery, Razorpay token links with auto-reminders, referral links after Won.
    Route::middleware(['role:admin,manager', 'module:bookings'])->prefix('bookings')->name('bookings.')->group(function () {
        Route::get('/', [BookingController::class, 'index'])->name('index');
        Route::get('/slots', [BookingController::class, 'slots'])->name('slots');
        Route::post('/', [BookingController::class, 'store'])->name('store');
        Route::put('/settings', [BookingController::class, 'updateSettings'])->name('settings');
        Route::post('/referrals', [BookingController::class, 'referrals'])->name('referrals');
        Route::post('/simulate', [BookingController::class, 'simulate'])->name('simulate');
        Route::post('/{booking}/reschedule', [BookingController::class, 'reschedule'])->name('reschedule');
        Route::post('/{booking}/cancel', [BookingController::class, 'cancel'])->name('cancel');
        Route::post('/{booking}/status', [BookingController::class, 'status'])->name('status');
        Route::post('/{booking}/payment', [BookingController::class, 'payment'])->name('payment');
    });

    // Follow-ups
    Route::middleware('module:follow-ups')->group(function () {
    Route::get('/follow-ups', [FollowUpController::class, 'index'])->name('follow-ups.index');
    // Smart Follow-ups (prototype V3): multi-day WhatsApp sequences with a preset library.
    Route::middleware('role:admin,manager')->prefix('follow-ups/sequences')->name('follow-ups.sequences.')->group(function () {
        Route::get('/', [FollowUpSequenceController::class, 'index'])->name('index');
        Route::post('/install', [FollowUpSequenceController::class, 'install'])->name('install');
        Route::put('/{sequence}', [FollowUpSequenceController::class, 'update'])->name('update');
        Route::post('/{sequence}/toggle', [FollowUpSequenceController::class, 'toggle'])->name('toggle');
        Route::post('/{sequence}/revival', [FollowUpSequenceController::class, 'revival'])->name('revival');
    });
    Route::post('/follow-ups', [FollowUpController::class, 'store'])->name('follow-ups.store');
    Route::patch('/follow-ups/{followUp}/done', [FollowUpController::class, 'markDone'])->name('follow-ups.mark-done');
    Route::patch('/follow-ups/{followUp}/reschedule', [FollowUpController::class, 'reschedule'])->name('follow-ups.reschedule');
    });

    // Support / Help desk (available to every user in the organization)
    Route::prefix('support')->group(function () {
        Route::get('/', [App\Http\Controllers\SupportController::class, 'index'])->name('support.index');
        Route::get('/new', [App\Http\Controllers\SupportController::class, 'create'])->name('support.create');
        Route::post('/', [App\Http\Controllers\SupportController::class, 'store'])->name('support.store');
        Route::get('/{ticket}', [App\Http\Controllers\SupportController::class, 'show'])->name('support.show');
        Route::post('/{ticket}/reply', [App\Http\Controllers\SupportController::class, 'reply'])->name('support.reply');
        Route::patch('/{ticket}/close', [App\Http\Controllers\SupportController::class, 'close'])->name('support.close');
        Route::patch('/{ticket}/reopen', [App\Http\Controllers\SupportController::class, 'reopen'])->name('support.reopen');
    });

    // Help center: how-to guides for every module and for the business setup (searchable, role-aware).
    Route::get('/help-center', [App\Http\Controllers\HelpCenterController::class, 'index'])->name('help-center.index');
    Route::get('/help-center/{slug}', [App\Http\Controllers\HelpCenterController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('help-center.show');

    // Meta Integration
    Route::middleware(['role:admin,manager', 'plan.integration:meta'])->group(function () {
        Route::get('/meta', [App\Http\Controllers\MetaController::class, 'index'])->name('meta.index');
        Route::get('/meta/connect', [App\Http\Controllers\MetaController::class, 'connect'])->name('meta.connect');
        Route::get('/meta/callback', [App\Http\Controllers\MetaController::class, 'callback'])->name('meta.callback');
        Route::get('/meta/select-page', [App\Http\Controllers\MetaController::class, 'selectPage'])->name('meta.select-page');
        Route::post('/meta/save-page', [App\Http\Controllers\MetaController::class, 'savePage'])->name('meta.save-page');
        Route::post('/meta/update-forms', [App\Http\Controllers\MetaController::class, 'updateForms'])->name('meta.update-forms');
        Route::post('/meta/sync', [App\Http\Controllers\MetaController::class, 'syncLeads'])->name('meta.sync');
        Route::post('/meta/quick-sync', [App\Http\Controllers\MetaController::class, 'quickSync'])->name('meta.quick-sync');
        Route::post('/meta/disconnect', [App\Http\Controllers\MetaController::class, 'disconnect'])->name('meta.disconnect');
        Route::post('/meta/refresh-forms', [App\Http\Controllers\MetaController::class, 'refreshForms'])->name('meta.refresh-forms');
        Route::post('/meta/resubscribe', [App\Http\Controllers\MetaController::class, 'resubscribe'])->name('meta.resubscribe');
        Route::get('/meta/form-lead-count', [App\Http\Controllers\MetaController::class, 'getFormLeadCount'])->name('meta.form-lead-count');
    });

    // Notifications
    Route::post('/notifications/mark-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-read');

    // Settings
    Route::prefix('settings')->group(function () {
        Route::get('/', [App\Http\Controllers\SettingsController::class, 'index'])->name('settings.index');
        Route::put('/profile', [App\Http\Controllers\SettingsController::class, 'updateProfile'])->name('settings.update-profile');
        Route::put('/password', [App\Http\Controllers\SettingsController::class, 'updatePassword'])->name('settings.update-password');
        Route::put('/notifications', [App\Http\Controllers\SettingsController::class, 'updateNotifications'])->name('settings.update-notifications');

        Route::middleware('role:admin,manager')->group(function () {
            Route::put('/business', [App\Http\Controllers\SettingsController::class, 'updateBusiness'])->name('settings.update-business');
        });

        Route::middleware('role:admin')->group(function () {
            // Team
            Route::get('/team', [App\Http\Controllers\SettingsController::class, 'team'])->name('settings.team');
            Route::get('/fields', [App\Http\Controllers\SettingsController::class, 'fields'])->name('settings.fields');
            Route::put('/fields', [App\Http\Controllers\SettingsController::class, 'updateFields'])->name('settings.fields.update');
            Route::post('/fields/reset', [App\Http\Controllers\SettingsController::class, 'resetFields'])->name('settings.fields.reset');
            Route::put('/vocabulary', [App\Http\Controllers\SettingsController::class, 'updateVocabulary'])->name('settings.vocabulary');
            Route::get('/access', [App\Http\Controllers\SettingsController::class, 'access'])->name('settings.access');
            Route::post('/access', [App\Http\Controllers\SettingsController::class, 'updateAccess'])->name('settings.update-access');
            Route::post('/team', [App\Http\Controllers\SettingsController::class, 'inviteMember'])->name('settings.invite-member');
            Route::put('/team/{user}', [App\Http\Controllers\SettingsController::class, 'updateMember'])->name('settings.update-member');
            Route::patch('/team/{user}/toggle', [App\Http\Controllers\SettingsController::class, 'toggleMember'])->name('settings.toggle-member');
            Route::delete('/team/{user}', [App\Http\Controllers\SettingsController::class, 'removeMember'])->name('settings.remove-member');

            // Billing redirect
            Route::get('/billing', [App\Http\Controllers\SettingsController::class, 'billing'])->name('settings.billing');

            // Danger Zone
            Route::delete('/account', [App\Http\Controllers\SettingsController::class, 'deleteAccount'])->name('settings.delete-account');
        });
    });

    // Automations
    Route::middleware(['role:admin,manager', 'module:automations'])->group(function () {
        Route::resource('automations', App\Http\Controllers\AutomationController::class);
        Route::patch('/automations/{automation}/toggle', [App\Http\Controllers\AutomationController::class, 'toggle'])->name('automations.toggle');
        Route::get('/automations/{automation}/logs', [App\Http\Controllers\AutomationController::class, 'logs'])->name('automations.logs');
        Route::post('/automations/{automation}/test', [App\Http\Controllers\AutomationController::class, 'test'])->name('automations.test');
    });

    // API Tokens & Webhooks (Integrations)
    Route::middleware(['role:admin,manager', 'module:integrations'])->group(function () {
        Route::get('/integrations', [App\Http\Controllers\ApiTokenController::class, 'index'])->name('api-tokens.index');
        Route::post('/integrations/tokens', [App\Http\Controllers\ApiTokenController::class, 'store'])->name('api-tokens.store')->middleware('plan.integration:api');
        Route::delete('/integrations/tokens/{apiToken}', [App\Http\Controllers\ApiTokenController::class, 'destroy'])->name('api-tokens.destroy')->middleware('plan.integration:api');
        Route::post('/integrations/webhooks', [App\Http\Controllers\ApiTokenController::class, 'storeWebhook'])->name('api-tokens.store-webhook')->middleware('plan.integration:api');
        Route::delete('/integrations/webhooks/{webhook}', [App\Http\Controllers\ApiTokenController::class, 'destroyWebhook'])->name('api-tokens.destroy-webhook')->middleware('plan.integration:api');
        Route::patch('/integrations/webhooks/{webhook}/toggle', [App\Http\Controllers\ApiTokenController::class, 'toggleWebhook'])->name('api-tokens.toggle-webhook')->middleware('plan.integration:api');
        Route::post('/integrations/webhooks/{webhook}/test', [App\Http\Controllers\ApiTokenController::class, 'testWebhook'])->name('api-tokens.test-webhook')->middleware('plan.integration:api');
    });
    
     // Call Tracking
    // Call Intelligence (prototype V3): recording → transcript → AI summary, commitments, objections, next action.
    Route::middleware(['role:admin,manager,agent', 'module:call-intelligence'])->prefix('call-intelligence')->name('call-intelligence.')->group(function () {
        Route::get('/', [CallIntelligenceController::class, 'index'])->name('index');
        Route::put('/settings', [CallIntelligenceController::class, 'updateSettings'])->name('settings');
        Route::post('/process', [CallIntelligenceController::class, 'process'])->name('process');
        Route::post('/backfill', [CallIntelligenceController::class, 'backfill'])->name('backfill');
        Route::get('/{transcript}', [CallIntelligenceController::class, 'show'])->name('show');
        Route::post('/{transcript}/retry', [CallIntelligenceController::class, 'retry'])->name('retry');
    });

    Route::middleware('module:calls')->group(function () {
    Route::get('/calls', [App\Http\Controllers\CallController::class, 'index'])->name('calls.index');
    Route::post('/calls/log', [App\Http\Controllers\CallController::class, 'logCall'])->name('calls.log');
    Route::patch('/calls/{callLog}/notes', [App\Http\Controllers\CallController::class, 'updateNotes'])->name('calls.update-notes');
    Route::post('/calls/initiate', [App\Http\Controllers\CallController::class, 'initiateCall'])->name('calls.initiate');
    Route::get('/calls/tracking-numbers', [App\Http\Controllers\CallController::class, 'trackingNumbers'])->name('calls.tracking-numbers');
    Route::post('/calls/tracking-numbers', [App\Http\Controllers\CallController::class, 'addTrackingNumber'])->name('calls.add-tracking-number');
    Route::delete('/calls/tracking-numbers/{number}', [App\Http\Controllers\CallController::class, 'deleteTrackingNumber'])->name('calls.delete-tracking-number');
    });
    
    
    // Billing & Payments
    Route::middleware('role:admin')->prefix('billing')->group(function () {
        Route::get('/', [App\Http\Controllers\BillingController::class, 'index'])->name('billing.index');
        Route::get('/checkout/{slug}', [App\Http\Controllers\BillingController::class, 'checkout'])->name('billing.checkout');
        Route::post('/verify-payment', [App\Http\Controllers\BillingController::class, 'verifyPayment'])->name('billing.verify-payment');
        Route::post('/verify-subscription', [App\Http\Controllers\BillingController::class, 'verifySubscription'])->name('billing.verify-subscription');
        Route::post('/cancel', [App\Http\Controllers\BillingController::class, 'cancelSubscription'])->name('billing.cancel');
        Route::get('/invoices/{invoice}', [App\Http\Controllers\BillingController::class, 'showInvoice'])->name('billing.invoice');
        Route::get('/invoices/{invoice}/download', [App\Http\Controllers\BillingController::class, 'downloadInvoice'])->name('billing.download-invoice');
    });
    
    // Meta Conversions API
    Route::middleware(['role:admin,manager', 'plan.integration:meta'])->prefix('meta-conversions')->group(function () {
        Route::get('/', [App\Http\Controllers\MetaConversionsController::class, 'index'])->name('capi.index');
        Route::post('/settings', [App\Http\Controllers\MetaConversionsController::class, 'saveSettings'])->name('capi.save-settings');
        Route::post('/page-pixel/{integration}', [App\Http\Controllers\MetaConversionsController::class, 'savePagePixel'])->name('capi.page-pixel.save');
        Route::delete('/page-pixel/{integration}', [App\Http\Controllers\MetaConversionsController::class, 'deletePagePixel'])->name('capi.page-pixel.delete');
        Route::post('/test', [App\Http\Controllers\MetaConversionsController::class, 'test'])->name('capi.test');
        Route::post('/send-event', [App\Http\Controllers\MetaConversionsController::class, 'sendEvent'])->name('capi.send-event');
        Route::post('/bulk-send', [App\Http\Controllers\MetaConversionsController::class, 'bulkSend'])->name('capi.bulk-send');
        Route::post('/retry-failed', [App\Http\Controllers\MetaConversionsController::class, 'retryFailed'])->name('capi.retry-failed');
        Route::get('/events', [App\Http\Controllers\MetaConversionsController::class, 'getEvents'])->name('capi.events');
    });

    // Property/business portals (MagicBricks, JustDial, ...)
    Route::middleware(['role:admin,manager', 'plan.integration:portal'])->group(function () {
        Route::get('/portals/{portal}', [App\Http\Controllers\PortalIntegrationController::class, 'show'])->name('portal.show');
        Route::post('/portals/{portal}/toggle', [App\Http\Controllers\PortalIntegrationController::class, 'toggle'])->name('portal.toggle');
        Route::post('/portals/{portal}/regenerate', [App\Http\Controllers\PortalIntegrationController::class, 'regenerate'])->name('portal.regenerate');
    });

    // Google Ads Integration (OAuth, assets sync, lead capture)
    Route::middleware(['role:admin,manager', 'plan.integration:google_ads'])->group(function () {
        Route::get('/google-ads', [App\Http\Controllers\GoogleAdsController::class, 'index'])->name('google-ads.index');
        Route::get('/google-ads/connect', [App\Http\Controllers\GoogleAdsController::class, 'connect'])->name('google-ads.connect');
        Route::get('/google-ads/callback', [App\Http\Controllers\GoogleAdsController::class, 'callback'])->name('google-ads.callback');
        Route::post('/google-ads/select-account', [App\Http\Controllers\GoogleAdsController::class, 'selectAccount'])->name('google-ads.select-account');
        Route::post('/google-ads/refresh', [App\Http\Controllers\GoogleAdsController::class, 'refreshAssets'])->name('google-ads.refresh');
        Route::post('/google-ads/update-forms', [App\Http\Controllers\GoogleAdsController::class, 'updateForms'])->name('google-ads.update-forms');
        Route::post('/google-ads/sync', [App\Http\Controllers\GoogleAdsController::class, 'sync'])->name('google-ads.sync');
        Route::post('/google-ads/quick-sync', [App\Http\Controllers\GoogleAdsController::class, 'quickSync'])->name('google-ads.quick-sync');
        Route::post('/google-ads/regenerate-webhook', [App\Http\Controllers\GoogleAdsController::class, 'regenerateWebhook'])->name('google-ads.regenerate-webhook');
        Route::post('/google-ads/disconnect', [App\Http\Controllers\GoogleAdsController::class, 'disconnect'])->name('google-ads.disconnect');

        // Offline Conversion Import (server-side optimization)
        Route::get('/google-conversions', [App\Http\Controllers\GoogleConversionsController::class, 'index'])->name('google-conversions.index');
        Route::post('/google-conversions/save', [App\Http\Controllers\GoogleConversionsController::class, 'save'])->name('google-conversions.save');
        Route::post('/google-conversions/refresh', [App\Http\Controllers\GoogleConversionsController::class, 'refreshActions'])->name('google-conversions.refresh');
        Route::post('/google-conversions/create-action', [App\Http\Controllers\GoogleConversionsController::class, 'createAction'])->name('google-conversions.create-action');
        Route::post('/google-conversions/retry-failed', [App\Http\Controllers\GoogleConversionsController::class, 'retryFailed'])->name('google-conversions.retry-failed');
    });

    // Stage-Event Mapping (CAPI)
    Route::middleware(['role:admin,manager', 'plan.integration:meta'])->group(function () {
        Route::get('/stage-events', [App\Http\Controllers\StageEventMappingController::class, 'index'])->name('stage-events.index');
        Route::post('/stage-events/save', [App\Http\Controllers\StageEventMappingController::class, 'save'])->name('stage-events.save');
        Route::post('/stage-events/{stage}/backfill', [App\Http\Controllers\StageEventMappingController::class, 'backfill'])->name('stage-events.backfill');
        Route::post('/stage-events/{stage}/test', [App\Http\Controllers\StageEventMappingController::class, 'testStageEvent'])->name('stage-events.test');
    });

    // Whatify (WhatsApp template messaging)
    Route::middleware(['role:admin,manager', 'plan.integration:whatify'])->prefix('whatify')->group(function () {
        Route::get('/', [App\Http\Controllers\WhatifyController::class, 'index'])->name('whatify.index');
        Route::post('/settings', [App\Http\Controllers\WhatifyController::class, 'saveSettings'])->name('whatify.save-settings');
        Route::post('/test', [App\Http\Controllers\WhatifyController::class, 'test'])->name('whatify.test');
        Route::get('/templates', [App\Http\Controllers\WhatifyController::class, 'templates'])->name('whatify.templates');
        Route::post('/send', [App\Http\Controllers\WhatifyController::class, 'sendTemplate'])->name('whatify.send');
    });

    // AiSensy (WhatsApp campaign / template messaging)
    Route::middleware(['role:admin,manager', 'plan.integration:aisensy'])->prefix('aisensy')->group(function () {
        Route::get('/', [App\Http\Controllers\AisensyController::class, 'index'])->name('aisensy.index');
        Route::post('/settings', [App\Http\Controllers\AisensyController::class, 'saveSettings'])->name('aisensy.save-settings');
        Route::get('/campaigns', [App\Http\Controllers\AisensyController::class, 'campaigns'])->name('aisensy.campaigns');
        Route::post('/test', [App\Http\Controllers\AisensyController::class, 'test'])->name('aisensy.test');
        Route::post('/send', [App\Http\Controllers\AisensyController::class, 'send'])->name('aisensy.send');
    });

    // Wallet (WhatsApp automation billing)
    Route::middleware('role:admin,manager')->prefix('wallet')->group(function () {
        Route::get('/', [App\Http\Controllers\WalletController::class, 'index'])->name('wallet.index');
        Route::post('/recharge/order', [App\Http\Controllers\WalletController::class, 'rechargeOrder'])->name('wallet.recharge-order');
        Route::post('/recharge/verify', [App\Http\Controllers\WalletController::class, 'rechargeVerify'])->name('wallet.recharge-verify');
        Route::post('/recharge/failed', [App\Http\Controllers\WalletController::class, 'rechargeFailed'])->name('wallet.recharge-failed');
    });

    // Add-ons marketplace — buy extras (WhatsApp Ads, AI Chat, …) on top of any plan.
    Route::middleware('role:admin,manager')->prefix('marketplace')->name('marketplace.')->group(function () {
        Route::get('/', [App\Http\Controllers\MarketplaceController::class, 'index'])->name('index');
        Route::post('/purchase', [App\Http\Controllers\MarketplaceController::class, 'purchase'])->middleware('role:admin')->name('purchase');
        Route::post('/verify', [App\Http\Controllers\MarketplaceController::class, 'verify'])->middleware('role:admin')->name('verify');
        Route::post('/failed', [App\Http\Controllers\MarketplaceController::class, 'failed'])->middleware('role:admin')->name('failed');
        Route::post('/request', [App\Http\Controllers\MarketplaceController::class, 'request'])->middleware('role:admin')->name('request');
    });

    // AI credit wallet — every AI charge is debited here; businesses top up via Razorpay.
    Route::middleware('role:admin,manager')->prefix('ai-wallet')->group(function () {
        Route::get('/', [App\Http\Controllers\AiWalletController::class, 'index'])->name('ai-wallet.index');
        Route::post('/recharge/order', [App\Http\Controllers\AiWalletController::class, 'rechargeOrder'])->name('ai-wallet.recharge-order');
        Route::post('/recharge/verify', [App\Http\Controllers\AiWalletController::class, 'rechargeVerify'])->name('ai-wallet.recharge-verify');
        Route::post('/recharge/failed', [App\Http\Controllers\AiWalletController::class, 'rechargeFailed'])->name('ai-wallet.recharge-failed');
    });
    // ----------------------------------------------------------------------
    // Feature modules (config('leadflow.php') → modules). Every route sits behind
    // module:<key> (organisation switch + per-member access); ModuleController::guard()
    // keeps records scoped to the current organisation.
    // ----------------------------------------------------------------------
    Route::middleware('module:tasks')->prefix('tasks')->name('tasks.')->group(function () {
        Route::get('/', [App\Http\Controllers\Modules\TaskController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\Modules\TaskController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\Modules\TaskController::class, 'store'])->name('store');
        Route::get('/{task}/edit', [App\Http\Controllers\Modules\TaskController::class, 'edit'])->name('edit');
        Route::put('/{task}', [App\Http\Controllers\Modules\TaskController::class, 'update'])->name('update');
        Route::patch('/{task}/toggle', [App\Http\Controllers\Modules\TaskController::class, 'toggle'])->name('toggle');
        Route::delete('/{task}', [App\Http\Controllers\Modules\TaskController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('module:projects')->prefix('projects')->name('projects.')->group(function () {
        Route::get('/', [App\Http\Controllers\Modules\ProjectController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\Modules\ProjectController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\Modules\ProjectController::class, 'store'])->name('store');
        Route::get('/{project}', [App\Http\Controllers\Modules\ProjectController::class, 'show'])->name('show');
        Route::get('/{project}/edit', [App\Http\Controllers\Modules\ProjectController::class, 'edit'])->name('edit');
        Route::put('/{project}', [App\Http\Controllers\Modules\ProjectController::class, 'update'])->name('update');
        Route::delete('/{project}', [App\Http\Controllers\Modules\ProjectController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('module:calendar')->get('calendar', [App\Http\Controllers\Modules\CalendarController::class, 'index'])->name('calendar.index');

    Route::middleware('module:meetings')->prefix('meetings')->name('meetings.')->group(function () {
        Route::get('/', [App\Http\Controllers\Modules\MeetingController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\Modules\MeetingController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\Modules\MeetingController::class, 'store'])->name('store');
        Route::get('/{meeting}/edit', [App\Http\Controllers\Modules\MeetingController::class, 'edit'])->name('edit');
        Route::put('/{meeting}', [App\Http\Controllers\Modules\MeetingController::class, 'update'])->name('update');
        Route::patch('/{meeting}/status', [App\Http\Controllers\Modules\MeetingController::class, 'status'])->name('status');
        Route::delete('/{meeting}', [App\Http\Controllers\Modules\MeetingController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('module:notes')->prefix('notes')->name('notes.')->group(function () {
        Route::get('/', [App\Http\Controllers\Modules\NoteController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\Modules\NoteController::class, 'store'])->name('store');
        Route::put('/{note}', [App\Http\Controllers\Modules\NoteController::class, 'update'])->name('update');
        Route::patch('/{note}/pin', [App\Http\Controllers\Modules\NoteController::class, 'togglePin'])->name('pin');
        Route::delete('/{note}', [App\Http\Controllers\Modules\NoteController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('module:targets')->prefix('targets')->name('targets.')->group(function () {
        Route::get('/', [App\Http\Controllers\Modules\TargetController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\Modules\TargetController::class, 'store'])->name('store');
        Route::delete('/{target}', [App\Http\Controllers\Modules\TargetController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('module:documents')->prefix('sales-documents')->name('sales-documents.')->group(function () {
        Route::get('/', [App\Http\Controllers\Modules\SalesDocumentController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\Modules\SalesDocumentController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\Modules\SalesDocumentController::class, 'store'])->name('store');
        Route::get('/{document}', [App\Http\Controllers\Modules\SalesDocumentController::class, 'show'])->name('show');
        Route::get('/{document}/edit', [App\Http\Controllers\Modules\SalesDocumentController::class, 'edit'])->name('edit');
        Route::put('/{document}', [App\Http\Controllers\Modules\SalesDocumentController::class, 'update'])->name('update');
        Route::patch('/{document}/status', [App\Http\Controllers\Modules\SalesDocumentController::class, 'status'])->name('status');
        Route::post('/{document}/convert', [App\Http\Controllers\Modules\SalesDocumentController::class, 'convert'])->name('convert');
        Route::delete('/{document}', [App\Http\Controllers\Modules\SalesDocumentController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('module:greetings')->prefix('greetings')->name('greetings.')->group(function () {
        Route::get('/', [App\Http\Controllers\Modules\GreetingController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\Modules\GreetingController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\Modules\GreetingController::class, 'store'])->name('store');
        Route::get('/{greeting}/edit', [App\Http\Controllers\Modules\GreetingController::class, 'edit'])->name('edit');
        Route::put('/{greeting}', [App\Http\Controllers\Modules\GreetingController::class, 'update'])->name('update');
        Route::get('/{greeting}/send', [App\Http\Controllers\Modules\GreetingController::class, 'sendPage'])->name('send');
        Route::post('/{greeting}/sent', [App\Http\Controllers\Modules\GreetingController::class, 'markSent'])->name('sent');
        Route::delete('/{greeting}', [App\Http\Controllers\Modules\GreetingController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('module:chat')->prefix('chat')->name('chat.')->group(function () {
        Route::get('/', [App\Http\Controllers\Modules\ChatController::class, 'index'])->name('index');
        Route::get('/messages', [App\Http\Controllers\Modules\ChatController::class, 'messages'])->name('messages');
        Route::post('/', [App\Http\Controllers\Modules\ChatController::class, 'store'])->name('store');
    });

    Route::middleware('module:hiring')->prefix('hiring')->name('hiring.')->group(function () {
        Route::get('/', [App\Http\Controllers\Modules\HiringController::class, 'index'])->name('index');
        Route::post('/jobs', [App\Http\Controllers\Modules\HiringController::class, 'storeJob'])->name('jobs.store');
        Route::post('/jobs/ai', [App\Http\Controllers\Modules\HiringController::class, 'aiJobDescription'])->name('jobs.ai');
        Route::get('/jobs/{job}/edit', [App\Http\Controllers\Modules\HiringController::class, 'editJob'])->name('jobs.edit');
        Route::put('/jobs/{job}', [App\Http\Controllers\Modules\HiringController::class, 'updateJob'])->name('jobs.update');
        Route::delete('/jobs/{job}', [App\Http\Controllers\Modules\HiringController::class, 'destroyJob'])->name('jobs.destroy');
        Route::post('/candidates', [App\Http\Controllers\Modules\HiringController::class, 'storeCandidate'])->name('candidates.store');
        Route::patch('/candidates/{candidate}/stage', [App\Http\Controllers\Modules\HiringController::class, 'stage'])->name('candidates.stage');
        Route::put('/candidates/{candidate}', [App\Http\Controllers\Modules\HiringController::class, 'updateCandidate'])->name('candidates.update');
        Route::post('/candidates/{candidate}/staff', [App\Http\Controllers\Modules\HiringController::class, 'addToStaff'])->name('candidates.staff');
        Route::get('/candidates/{candidate}/edit', [App\Http\Controllers\Modules\HiringController::class, 'editCandidate'])->name('candidates.edit');
        Route::delete('/candidates/{candidate}', [App\Http\Controllers\Modules\HiringController::class, 'destroyCandidate'])->name('candidates.destroy');
    });

    Route::middleware('module:hrms')->prefix('hrms')->name('hrms.')->group(function () {
        Route::get('/', [App\Http\Controllers\Modules\HrmsController::class, 'index'])->name('index');
        Route::post('/profiles', [App\Http\Controllers\Modules\HrmsController::class, 'storeProfile'])->name('profiles.store');
        Route::put('/profiles/{profile}', [App\Http\Controllers\Modules\HrmsController::class, 'updateProfile'])->name('profiles.update');
        Route::get('/attendance', [App\Http\Controllers\Modules\HrmsController::class, 'attendance'])->name('attendance');
        Route::post('/attendance/mark', [App\Http\Controllers\Modules\HrmsController::class, 'markAttendance'])->name('attendance.mark');
        Route::get('/leaves', [App\Http\Controllers\Modules\HrmsController::class, 'leaves'])->name('leaves');
        Route::post('/leaves', [App\Http\Controllers\Modules\HrmsController::class, 'storeLeave'])->name('leaves.store');
        Route::patch('/leaves/{leave}/status', [App\Http\Controllers\Modules\HrmsController::class, 'leaveStatus'])->name('leaves.status');
    });

    Route::middleware('module:payroll')->prefix('payroll')->name('payroll.')->group(function () {
        Route::get('/', [App\Http\Controllers\Modules\PayrollController::class, 'index'])->name('index');
        Route::post('/generate', [App\Http\Controllers\Modules\PayrollController::class, 'generate'])->name('generate');
        Route::get('/{run}', [App\Http\Controllers\Modules\PayrollController::class, 'show'])->name('show');
        Route::patch('/{run}/pay', [App\Http\Controllers\Modules\PayrollController::class, 'markPaid'])->name('pay');
    });
    Route::middleware('module:service')->prefix('service')->name('service.')->group(function () {
        Route::get('/', [App\Http\Controllers\Modules\ServiceController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\Modules\ServiceController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\Modules\ServiceController::class, 'store'])->name('store');
        Route::get('/{job}', [App\Http\Controllers\Modules\ServiceController::class, 'show'])->name('show');
        Route::get('/{job}/edit', [App\Http\Controllers\Modules\ServiceController::class, 'edit'])->name('edit');
        Route::put('/{job}', [App\Http\Controllers\Modules\ServiceController::class, 'update'])->name('update');
        Route::patch('/{job}/status', [App\Http\Controllers\Modules\ServiceController::class, 'status'])->name('status');
        Route::post('/{job}/note', [App\Http\Controllers\Modules\ServiceController::class, 'note'])->name('note');
        Route::patch('/{job}/assign', [App\Http\Controllers\Modules\ServiceController::class, 'assign'])->name('assign');
        Route::delete('/{job}', [App\Http\Controllers\Modules\ServiceController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('module:campaigns')->prefix('campaigns')->name('campaigns.')->group(function () {
        Route::get('/', [App\Http\Controllers\Modules\BulkCampaignController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\Modules\BulkCampaignController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\Modules\BulkCampaignController::class, 'store'])->name('store');
        Route::get('/{campaign}', [App\Http\Controllers\Modules\BulkCampaignController::class, 'show'])->name('show');
        Route::post('/{campaign}/send', [App\Http\Controllers\Modules\BulkCampaignController::class, 'send'])->name('send');
        Route::get('/{campaign}/links', [App\Http\Controllers\Modules\BulkCampaignController::class, 'links'])->name('links');
        Route::patch('/recipients/{recipient}/sent', [App\Http\Controllers\Modules\BulkCampaignController::class, 'markSent'])->name('recipients.sent');
        Route::post('/{campaign}/cancel', [App\Http\Controllers\Modules\BulkCampaignController::class, 'cancel'])->name('cancel');
        Route::delete('/{campaign}', [App\Http\Controllers\Modules\BulkCampaignController::class, 'destroy'])->name('destroy');
    });

});
