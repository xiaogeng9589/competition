<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Artisan::command('fees:close-expired', function () {
    $this->info('已关闭 '.app(\App\Services\FeePolicyService::class)->closeExpired().' 条超时收费单');
});
\Illuminate\Support\Facades\Schedule::command('fees:close-expired')->everyMinute()->withoutOverlapping();
