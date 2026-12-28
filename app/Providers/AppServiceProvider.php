<?php

namespace App\Providers;

use App\Contracts\AnalyticsDriverInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Models\Link;
use App\Models\Subscription;
use App\Models\User;
use App\Observers\ActivityObserver;
use App\Observers\LinkObserver;
use App\Observers\SubscriptionObserver;
use App\Observers\UserObserver;
use App\Services\ActivityRecorder;
use App\Services\Analytics\AnalyticsService;
use App\Services\ErrorRecorder;
use App\Services\Payment\PaymentGatewayManager;
use Carbon\CarbonInterval;
use Illuminate\Auth\Events\Failed;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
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

        // One instance, because it can be paused.
        $this->app->singleton(ActivityRecorder::class);

        // One instance, because it remembers which exceptions it has.
        $this->app->singleton(ErrorRecorder::class);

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
        // The activity log comes first: the other observers may save the record again, which hides what changed.
        foreach (ActivityObserver::models() as $model) {
            $model::observe(ActivityObserver::class);
        }

        // A wrong password for an existing account. Other addresses are not logged, because anyone can
        // try as many as they like, and a person may type a password in the wrong field.
        Event::listen(function (Failed $event) {
            if ($event->user instanceof User) {
                app(ActivityRecorder::class)->record('account.sign_in_failed', "Wrong password for account {$event->user->email}", $event->user);
            }
        });

        Link::observe(LinkObserver::class);
        User::observe(UserObserver::class);
        Subscription::observe(SubscriptionObserver::class);

        // ── Errors ───────────────────────────────────────────────────────────
        // For Super admin > Errors. The log file keeps working as before.
        Event::listen(MessageLogged::class, [ErrorRecorder::class, 'logged']);
        Event::listen(JobFailed::class, [ErrorRecorder::class, 'jobFailed']);
        Event::listen(JobExceptionOccurred::class, [ErrorRecorder::class, 'jobStumbled']);

        // ── Claude connector ─────────────────────────────────────────────────
        // Claude renews its access by itself, and has to sign in again after 30 days without use.
        Passport::tokensExpireIn(CarbonInterval::hour());
        Passport::refreshTokensExpireIn(CarbonInterval::days(30));
        Passport::authorizationView(function (array $parameters) {
            abort_unless($parameters['user']->canConnectClaude(), 403, 'Only a super admin can connect Claude to this site.');

            return response()->view('auth.connect-claude', $parameters);
        });

        // Only a person who presses Connect creates a code, so this skips the hourly renewals.
        Passport::authCodeModel()::created(fn () => app(ActivityRecorder::class)->record('claude.connected', 'Connected Claude to this site'));

        // ── View Composers ───────────────────────────────────────────────────
        // Share the current subscription with all views for feature-gating.
        View::composer('*', function ($view) {
            if (Auth::check()) {
                $view->with('currentSubscription', Auth::user()->activeSubscription());
            }
        });
    }
}
