<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// PBI-19: Jadwal pendukung sinkronisasi berita sampah Indonesia
$beritaIntervalMenit = (int) config('berita.interval_menit', 15);
if ($beritaIntervalMenit > 0 && $beritaIntervalMenit < 60) {
    $beritaCron = $beritaIntervalMenit === 1
        ? '* * * * *'
        : "*/{$beritaIntervalMenit} * * * *";
} else {
    $beritaIntervalJam = $beritaIntervalMenit >= 60
        ? max(1, (int) floor($beritaIntervalMenit / 60))
        : max(1, (int) config('berita.interval_jam', 6));
    $beritaCron = $beritaIntervalJam >= 24
        ? '0 0 * * *'
        : "0 */{$beritaIntervalJam} * * *";
}

Schedule::command('berita:sinkronisasi')
    ->cron($beritaCron)
    ->withoutOverlapping();
