<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(\Illuminate\Foundation\Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jalankan setiap menit, lalu command-nya yang cek jadwal dari DB
Schedule::command('inventory:send-daily-report')->everyMinute();

// Laporan harian jam 17:00
Schedule::command('inventory:send-daily-report')->everyMinute();

// Cek rental belum dikembalikan — setiap hari jam 09:00
Schedule::command('inventory:check-rental-returns')->dailyAt('09:00');

// Backup tiap Minggu hari Minggu jam 01:00
Schedule::command('backup:google-drive')->weekly()->sundays()->at('01:00');