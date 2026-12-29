<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use App\Models\SubscriptionPlan;
use App\Models\CallLog;
use App\Models\Lead;
use App\Models\Organization;
use App\Observers\CallLogObserver;
use App\Observers\LeadObserver;
use App\Models\User;
use App\Services\LeadService;
use App\Services\AutomationService;
use App\Services\WebhookService;
use App\Services\MetaConversionsApiService;
use App\Services\MetaStageEventService;


class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        // Lead: Junk Shield on create, referral thank-you / sequence stop on Won.
        Lead::observe(LeadObserver::class);
        // Call logs: Missed Call (DNP) follow-up sequence.
        CallLog::observe(CallLogObserver::class);
        $this->app->singleton(LeadService::class, function ($app) {
    return new LeadService($app->make(AutomationService::class), $app->make(WebhookService::class), $app->make(MetaConversionsApiService::class), $app->make(MetaStageEventService::class));
    
});

        // Blade directives
        Blade::directive('rupee', function ($expression) {
            return "<?php echo '₹' . number_format($expression, 0); ?>";
        });

        Blade::directive('timeago', function ($expression) {
            return "<?php echo $expression ? $expression->diffForHumans() : '—'; ?>";
        });

        // Website trial offer: driven by the plan flagged "trial_enabled" in Super Admin > Plans.
        // When no plan is offering a trial, trial CTAs fall back to the contact page.
        View::composer(['website.*', 'auth.*'], function ($view) {
            static $offer = null;

            if ($offer === null) {
                $plan = SubscriptionPlan::trialPlan();
                $offer = [
                    'siteTrial' => $plan,
                    'trialPriceLabel' => $plan?->trial_price_label,
                    'trialUrl' => $plan ? route('website.trial') : route('website.contact'),
                    'trialCta' => $plan ? 'Start ' . $plan->trial_price_label . ' Trial' : 'Book a Free Demo',
                ];
            }

            \App\Support\TrialOffer::applyToTranslations();

            $view->with($offer);
        });

        // Gates
        Gate::define('manage-organization', function (User $user) {
            return $user->isAdmin();
        });

        Gate::define('manage-team', function (User $user) {
            return $user->isManager();
        });

        Gate::define('view-reports', function (User $user) {
            return $user->isManager();
        });
    }
}