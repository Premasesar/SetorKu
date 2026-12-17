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

        // Pemicu pembaruan otomatis langsung saat halaman dibuka/di-refresh ketika data stale
        // sehingga satu kali refresh langsung menampilkan berita terbaru.
        $this->newsFeedService->refreshIfStale();

        $articles = NewsArticle::query()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(9);

        $lastSyncedAt = $this->newsFeedService->lastSyncedAt();

        return view('portal.news', compact('articles', 'lastSyncedAt'));
    }
}
