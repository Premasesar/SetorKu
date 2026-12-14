<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Artikel berita sampah & lingkungan Indonesia hasil agregasi RSS — PBI-19.
 *
 * Hanya menyimpan metadata publik (judul, ringkasan pendek, tautan asli,
 * gambar opsional, nama sumber, dan waktu publikasi/pengambilan).
 */
class NewsArticle extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'url',
        'url_hash',
        'summary',
        'image_url',
        'source_name',
        'published_at',
        'fetched_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'fetched_at' => 'datetime',
        ];
    }

    /**
     * Hitung hash SHA-256 deterministik dari URL artikel untuk deduplikasi.
     */
    public static function hashUrl(string $url): string
    {
        return hash('sha256', trim($url));
    }
}
