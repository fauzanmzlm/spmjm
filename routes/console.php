<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('licenses:notify-expiry')->daily();

Schedule::command('deaths:sync-jpn')
    ->monthlyOn(1, '02:00')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('cpd:sync-mycpd')
    ->daily()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('tpc:notify-quota-expiry')
    ->daily()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('tpc:notify-certificate-expiry')
    ->daily()
    ->withoutOverlapping()
    ->onOneServer();
