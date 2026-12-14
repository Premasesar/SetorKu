<?php

namespace App\Http\Controllers;

use App\Models\NewsArticle;
use App\Services\NewsFeedService;
use Illuminate\Http\Request;

/**
 * Halaman Berita Sampah Indonesia (read-only) untuk peran Nasabah — PBI-19.
 */
class CustomerNewsController extends Controller
{
    public function __construct(private readonly NewsFeedService $newsFeedService)
    {
    }

    public function index(Request $request)
    {
        abort_unless($request->user()?->isNasabah(), 403);

        // Pemicu pembaruan otomatis: sinkron langsung jika tabel kosong (maks 10 detik),
        // atau setelah respons dikirim jika data sudah melewati interval_jam.
        $this->newsFeedService->refreshIfStale(afterResponse: true);

        $articles = NewsArticle::query()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(9);

        $lastSyncedAt = $this->newsFeedService->lastSyncedAt();

        return view('portal.news', compact('articles', 'lastSyncedAt'));
    }
}
