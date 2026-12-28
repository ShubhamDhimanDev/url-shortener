<?php

use App\Models\ActivityLog;
use App\Models\ErrorReport;
use App\Services\ClaudeConnectionService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Task Scheduling
|--------------------------------------------------------------------------
|
| Registered commands are resolved from the service container, so dependency
| injection (e.g. PaymentGatewayInterface) works out of the box.
|
*/

// Notify users whose trial ends within 3 days — runs once a day at 09:00.
Schedule::command('subscriptions:trial-reminders')->dailyAt('09:00')->withoutOverlapping();

// Sync subscription statuses with the payment gateway — runs nightly at 02:00.
Schedule::command('subscriptions:sync')->dailyAt('02:00')->withoutOverlapping()->runInBackground();

// Renew SSL certificates for custom domains expiring within 30 days — runs weekly at 03:00.
Schedule::command('domains:renew-ssl')->weekly()->at('03:00')->withoutOverlapping()->runInBackground();

// Clean up after the Claude connector: ended sign-ins, and registrations that nobody finished — runs once a day at 03:30.
Schedule::command('passport:purge')->dailyAt('03:30')->withoutOverlapping();
Schedule::call(fn () => app(ClaudeConnectionService::class)->deleteUnusedClients())->dailyAt('03:30')->name('claude:delete-unused-clients')->withoutOverlapping();

// Delete old entries of the activity log and old errors — runs once a day at 03:45.
Schedule::call(fn () => ActivityLog::deleteOld())->dailyAt('03:45')->name('activity:delete-old')->withoutOverlapping();
Schedule::call(fn () => ErrorReport::deleteOld())->dailyAt('03:45')->name('errors:delete-old')->withoutOverlapping();

// Get the latest list of dangerous websites — runs once a day at 04:30.
Schedule::command('links:update-threat-list')->dailyAt('04:30')->withoutOverlapping()->runInBackground();
