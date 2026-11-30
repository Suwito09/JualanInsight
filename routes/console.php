<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hari 10 SaaS: pengingat & pembekuan langganan, tiap hari 08:00.
// Agar jalan di server, tambahkan cron: * * * * * php /path/ke/artisan schedule:run
Schedule::command('app:periksa-langganan')->dailyAt('08:00');
