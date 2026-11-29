<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('invoices:update-due-statuses')
    ->dailyAt('00:05')
    ->onOneServer();

Schedule::command('device-accounts:mark-expired')
    ->dailyAt('00:05')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('invoices:generate-overdue-monthly')
    ->dailyAt('00:10')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('accounts:refresh-current-due-dates')
    ->dailyAt('00:10')
    ->timezone((string) config('app.timezone'))
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('invoices:group-by-classification --period=1')
    ->monthlyOn(15, '23:59')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('invoices:group-by-classification --period=2')
    ->lastDayOfMonth('23:59')
    ->withoutOverlapping()
    ->onOneServer();
