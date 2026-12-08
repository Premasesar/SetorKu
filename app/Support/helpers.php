<?php

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

if (! function_exists('format_rupiah')) {
    /**
     * Format nominal uang ke format Rupiah konsisten (contoh: Rp 9.750,00).
     */
    function format_rupiah(float|int|string|null $amount, int $decimals = 2, bool $withPrefix = true): string
    {
        $numeric = is_numeric($amount) ? (float) $amount : 0.0;
        $formatted = number_format($numeric, $decimals, ',', '.');

        return $withPrefix ? 'Rp ' . $formatted : $formatted;
    }
}

if (! function_exists('format_angka')) {
    /**
     * Format angka mengikuti locale aktif (ID: koma desimal, EN: titik desimal).
     */
    function format_angka(float|int|string|null $value, int $decimals = 2): string
    {
        $numeric = is_numeric($value) ? (float) $value : 0.0;
        $isEnglish = app()->getLocale() === 'en';

        return number_format($numeric, $decimals, $isEnglish ? '.' : ',', $isEnglish ? ',' : '.');
    }
}

if (! function_exists('format_tanggal')) {
    /**
     * Format tanggal dengan locale Carbon aktif (default: d-m-Y).
     */
    function format_tanggal(CarbonInterface|string|null $date, string $format = 'd-m-Y', string $fallback = '-'): string
    {
        if ($date === null || $date === '') {
            return $fallback;
        }

        $locale = app()->getLocale();

        if ($date instanceof CarbonInterface) {
            return $date->copy()->locale($locale)->translatedFormat($format);
        }

        try {
            return Carbon::parse($date)->locale($locale)->translatedFormat($format);
        } catch (\Throwable) {
            return $fallback;
        }
    }
}

if (! function_exists('format_waktu')) {
    /**
     * Format tanggal & waktu dengan locale Carbon aktif (default: d-m-Y H:i).
     */
    function format_waktu(CarbonInterface|string|null $date, string $format = 'd-m-Y H:i', string $fallback = '-'): string
    {
        return format_tanggal($date, $format, $fallback);
    }
}
