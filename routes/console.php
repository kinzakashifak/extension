<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Schedule::command(\App\Console\Commands\RefreshAppleCertificate::class)
    ->monthly();

Schedule::job(new \App\Jobs\SendTrialExpiryNotifications)
    ->dailyAt('09:00')
    ->onFailure(function () {
        Log::error('Failed to send trial expiry notifications');
    });

Schedule::job(new \App\Jobs\CheckVpsHealth)
    ->everyMinute()
    ->onFailure(function () {
        Log::channel('vps')->error('Failed to check VPS health');
    });

Schedule::job(new \App\Jobs\CleanupOldVpsMetrics)
    ->daily()
    ->at('02:00')
    ->onFailure(function () {
        Log::channel('vps')->error('Failed to cleanup old VPS metrics');
    });

Schedule::job(new \App\Jobs\AggregateVpsMetrics)
    ->hourlyAt(5)
    ->onFailure(function () {
        Log::channel('vps')->error('Failed to aggregate VPS metrics');
    });

Schedule::command(\App\Console\Commands\ExtensionExpireProxySessions::class)
    ->everyMinute();
