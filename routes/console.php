<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule: Generate waste deliveries automatically
Schedule::command('deliveries:generate --days=7')
    ->daily()
    ->at('00:00')
    ->description('Generate waste deliveries for the next 7 days');
