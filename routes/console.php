<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Otomatis aktifkan 6 sesi reguler (08:00–20:00) saat memasuki bulan baru
// jika bulan berjalan belum memiliki slot reguler.
Schedule::command('reguler:ensure-monthly-slots')
    ->dailyAt('00:05')
    ->withoutOverlapping();
