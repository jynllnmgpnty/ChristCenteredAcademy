<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('billing:assess-current-school-year')
    ->dailyAt('01:00')
    ->withoutOverlapping();
Schedule::command('billing:sync-statuses')
    ->dailyAt('02:00')
    ->withoutOverlapping();
Schedule::command('reminders:dispatch billing')->monthlyOn(1, '08:00');
Schedule::command('cca:send-fee-reminders')
    ->dailyAt('08:00')
    ->timezone('Asia/Manila')
    ->withoutOverlapping();
Schedule::command('reminders:dispatch enrollment')->monthlyOn(1, '08:30');
Schedule::command('reminders:dispatch grades')
    ->monthlyOn(1, '09:00')
    ->when(fn () => in_array(now()->month, [1, 4, 7, 10], true));

Schedule::command('queue:work --stop-when-empty --tries=3 --timeout=120')
    ->everyMinute()
    ->withoutOverlapping();

// Automated System Backups & Disaster Recovery Maintenance
Schedule::command('backup:run --type=database --note="Automated Daily Snapshot"')
    ->dailyAt('02:00')
    ->timezone('Asia/Manila')
    ->withoutOverlapping();

Schedule::command('backup:run --type=full --note="Automated Weekly System Archive"')
    ->weeklyOn(0, '03:00')
    ->timezone('Asia/Manila')
    ->withoutOverlapping();

Schedule::command('backup:clean')
    ->dailyAt('04:00')
    ->timezone('Asia/Manila')
    ->withoutOverlapping();
