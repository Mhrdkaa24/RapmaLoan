<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jalankan scheduler Laravel (cron: * * * * * php artisan schedule:run) agar dua tugas ini berjalan otomatis.
Schedule::command('loans:send-overdue-reminders')->dailyAt('07:00');
Schedule::command('loans:expire-pending')->dailyAt('00:30');
