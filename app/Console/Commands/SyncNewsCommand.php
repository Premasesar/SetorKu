<?php

namespace App\Console\Commands;

use App\Services\NewsFeedService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Artisan Command sinkronisasi berita sampah Indonesia — PBI-19.
 */
class SyncNewsCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'berita:sinkronisasi {--force : Paksa sinkronisasi meskipun data belum melewati interval}';

    /**
     * @var string
     */
    protected $description = 'Sinkronisasi berita sampah Indonesia terbaru dari feed RSS resmi';

    public function handle(NewsFeedService $newsFeedService): int
    {
        $force = (bool) $this->option('force');

        if (! config('berita.aktif', true) && ! $force) {
            $this->info('Fitur berita sedang nonaktif (BERITA_AKTIF=false). Gunakan --force untuk menjalankan manual.');

            return self::SUCCESS;
        }

        if (! $force && ! $newsFeedService->isStale()) {
            $this->info('Data berita masih terbaru (belum melewati interval). Gunakan --force untuk memaksa sinkronisasi.');

            return self::SUCCESS;
        }

        $lock = Cache::lock(NewsFeedService::SYNC_LOCK_KEY, 90);
        if (! $lock->get()) {
            $this->warn('Sinkronisasi berita sedang berjalan di proses lain.');

            return self::SUCCESS;
        }

        try {
            $summary = $newsFeedService->sync();
        } finally {
            $lock->release();
        }

        $failedList = $summary['sumber_gagal'] === []
            ? 'tidak ada'
            : implode(', ', $summary['sumber_gagal']);

        $this->info('Sinkronisasi berita selesai.');
        $this->line(sprintf(
            'Baru: %d | Diperbarui: %d | Dilewati: %d | Dihapus: %d',
            $summary['baru'],
            $summary['diperbarui'],
            $summary['dilewati'],
            $summary['dihapus']
        ));
        $this->line('Sumber gagal: ' . $failedList);

        return self::SUCCESS;
    }
}
