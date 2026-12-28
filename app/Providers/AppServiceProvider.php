<?php

namespace App\Providers;

use App\Contracts\AnalyticsDriverInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Models\Link;
use App\Models\Subscription;
use App\Models\User;
use App\Observers\LinkObserver;
use App\Observers\SubscriptionObserver;
use App\Observers\UserObserver;
use App\Services\Analytics\AnalyticsService;
use App\Services\Payment\PaymentGatewayManager;
use Carbon\CarbonInterval;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind the payment gateway interface to the manager's default driver.
        // This allows type-hinting PaymentGatewayInterface anywhere in the app.
        $this->app->singleton(
            PaymentGatewayInterface::class,
            fn () => app(PaymentGatewayManager::class)->driver()
        );

        // Bind the analytics driver interface to the concrete MySQL implementation.
        $this->app->singleton(AnalyticsService::class);
        $this->app->alias(AnalyticsService::class, AnalyticsDriverInterface::class);

        // Before Passport adds its routes. Only the sign-in that Claude uses is needed.
        Passport::$deviceCodeGrantEnabled = false;
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // ── Observers ────────────────────────────────────────────────────────
        // Registered here so they apply for every request / queue worker.
        Link::observe(LinkObserver::class);
        User::observe(UserObserver::class);
        Subscription::observe(SubscriptionObserver::class);

        // ── Claude connector ─────────────────────────────────────────────────
        // Claude renews its access by itself, and has to sign in again after 30 days without use.
        Passport::tokensExpireIn(CarbonInterval::hour());
        Passport::refreshTokensExpireIn(CarbonInterval::days(30));
        Passport::authorizationView(function (array $parameters) {
            abort_unless($parameters['user']->canConnectClaude(), 403, 'Only a super admin can connect Claude to this site.');

            return response()->view('auth.connect-claude', $parameters);
        });

        // ── View Composers ───────────────────────────────────────────────────
        // Share the current subscription with all views for feature-gating.
        View::composer('*', function ($view) {
            if (Auth::check()) {
                $view->with('currentSubscription', Auth::user()->activeSubscription());
            }
        });
    }
}
