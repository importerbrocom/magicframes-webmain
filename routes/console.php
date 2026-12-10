<?php

use Illuminate\Support\Facades\Schedule;

// Needs ONE cron entry on the server:  * * * * * cd /path/to/site && php artisan schedule:run >> /dev/null 2>&1
if (config('backup.enabled')) {
    Schedule::command('site:backup')->dailyAt(config('backup.time'))->withoutOverlapping();
}

// Keep the home page Instagram feed fresh (does nothing until a token is saved in Site settings)
Schedule::command('instagram:sync')->hourly()->withoutOverlapping();

// Enquiries that could not reach the CRM yet (does nothing until CRM_LEADS_URL / CRM_LEADS_TOKEN are set)
Schedule::command('crm:push')->everyTenMinutes()->withoutOverlapping();

// Google reviews for the testimonials slider (does nothing until an API key is saved in Site settings)
Schedule::command('reviews:sync')->dailyAt('04:30')->withoutOverlapping();
