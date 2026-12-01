<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Blade;
use App\Models\Organization;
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