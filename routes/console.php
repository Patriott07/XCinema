<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(\Illuminate\Foundation\Inspiring::quote());
})->purpose('Display an inspiring quote');

// Expire booking pending yang lewat batas waktu pembayaran (15 menit).
// Catatan: di server tanpa cron, jalankan `php artisan schedule:work`
// atau andalkan lazy-expire saat akses halaman terkait.
Schedule::command('bookings:expire')->everyMinute();