<?php

namespace App\Services;

use App\Models\NewsArticle;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SimpleXMLElement;
use Throwable;

/**
 * Layanan agregasi berita sampah & lingkungan Indonesia via RSS/Atom — PBI-19.
 *
 * - Hanya mengambil metadata publik (judul, ringkasan <= 300 karakter, tautan asli,
 *   gambar opsional, nama sumber, tanggal publikasi). Tidak menyalin isi penuh.
 * - Menggunakan Http facade Laravel + SimpleXML bawaan PHP (tanpa paket baru).
 * - Penanda sinkronisasi terakhir disimpan pada Cache (database di lokal & Render)
 *   dengan fallback ke NewsArticle::max('fetched_at') agar aman di filesystem ephemeral.
 */
class NewsFeedService
{
    public const LAST_SYNC_CACHE_KEY = 'berita:last_sync_at';

    public const FAILED_COOLDOWN_CACHE_KEY = 'berita:failed_cooldown_until';

    public const SYNC_LOCK_KEY = 'berita:sync_lock';

    private const MAX_SUMMARY_LENGTH = 300;

    private const MAX_TITLE_LENGTH = 255;

    /**
     * Peta nama/singkatan bulan Bahasa Indonesia -> Bahasa Inggris untuk parsing tanggal RSS.
     *
     * @var array<string, string>
     */
    private const INDONESIAN_MONTHS = [
        'januari' => 'Jan',
        'februari' => 'Feb',
        'maret' => 'Mar',
        'april' => 'Apr',
        'mei' => 'May',
        'juni' => 'Jun',
        'juli' => 'Jul',
        'agustus' => 'Aug',
        'september' => 'Sep',
        'oktober' => 'Oct',
        'november' => 'Nov',
        'desember' => 'Dec',
        'agt' => 'Aug',
        'agu' => 'Aug',
        'okt' => 'Oct',
        'des' => 'Dec',
    ];

    /**
     * Ambil seluruh sumber RSS/Atom terkonfigurasi secara paralel (Http::pool),
     * saring kata kunci, sanitasi, simpan anti-duplikat (upsert url_hash),
     * dan hapus artikel kedaluwarsa.
     *
     * @return array{baru: int, diperbarui: int, dilewati: int, dihapus: int, sumber_gagal: list<string>}
     */
    public function sync(?int $maxTotalSeconds = null): array
    {
        $now = now();

        $sources = config('berita.sumber', []);
        $httpTimeout = max(2, (int) config('berita.http_timeout', 8));
        $maxItemsPerSource = max(1, (int) config('berita.maks_item_per_sumber', 30));
        $maxAgeDays = max(1, (int) config('berita.maks_umur_hari', 90));
        $intervalHours = max(1, (int) config('berita.interval_jam', 6));
        $userAgent = (string) config('berita.user_agent', 'SetorKu/1.0 (RSS News Reader)');
        $cutoff = $now->copy()->subDays($maxAgeDays);

        $dilewati = 0;
        $sumberGagal = [];
        $succeededSources = 0;

        /** @var array<string, array<string, mixed>> $collectedByHash */
        $collectedByHash = [];

        /** @var array<string, array{name: string, url: string}> $validSources */
        $validSources = [];

        foreach ($sources as $index => $source) {
            if (! is_array($source)) {
                continue;
            }

            $sourceName = trim((string) ($source['name'] ?? 'Sumber Berita'));
            $sourceUrl = trim((string) ($source['url'] ?? ''));

            if ($this->sanitizeHttpUrl($sourceUrl) === null) {
                $sumberGagal[] = $sourceName;
                Log::warning('Sumber feed berita memiliki URL tidak valid.', [
                    'source' => $sourceName,
                    'url' => $sourceUrl,
                ]);
                continue;
            }

            $validSources['source_' . $index] = [
                'name' => $sourceName,
                'url' => $sourceUrl,
            ];
        }

        if ($validSources !== []) {
            $requestTimeout = $maxTotalSeconds !== null
                ? min($httpTimeout, max(2, $maxTotalSeconds))
                : $httpTimeout;
            $connectTimeout = min(4, $requestTimeout);
            $headers = [
                'User-Agent' => $userAgent,
                'Accept' => 'application/rss+xml, application/atom+xml, application/xml, text/xml;q=0.9, */*;q=0.8',
            ];

            /** @var array<string, Throwable> $poolExceptions */
            $poolExceptions = [];
            $responses = [];

            try {
                $responses = Http::pool(function (Pool $pool) use (
                    $validSources,
                    $headers,
                    $connectTimeout,
                    $requestTimeout,
                    &$poolExceptions
                ): void {
                    foreach ($validSources as $key => $source) {
                        try {
                            $pool->as($key)
                                ->withHeaders($headers)
                                ->connectTimeout($connectTimeout)
                                ->timeout($requestTimeout)
                                ->get($source['url']);
                        } catch (Throwable $e) {
                            $poolExceptions[$key] = $e;
                        }
                    }
                });
            } catch (Throwable $e) {
                Log::warning('Pool sinkronisasi feed berita gagal dieksekusi.', [
                    'error' => $e->getMessage(),
                ]);
                foreach ($validSources as $key => $source) {
                    $poolExceptions[$key] = $e;
                }
            }

            foreach ($validSources as $key => $source) {
                $sourceName = $source['name'];
                $sourceUrl = $source['url'];
                $response = $poolExceptions[$key] ?? ($responses[$key] ?? null);

                if ($response instanceof Throwable) {
                    $sumberGagal[] = $sourceName;
                    Log::warning('Terjadi kesalahan saat sinkronisasi sumber feed berita.', [
                        'source' => $sourceName,
                        'url' => $sourceUrl,
                        'error' => $response->getMessage(),
                    ]);
                    continue;
                }

                if (! ($response instanceof Response)) {
                    $sumberGagal[] = $sourceName;
                    Log::warning('Respons feed berita tidak dikenali.', [
                        'source' => $sourceName,
                        'url' => $sourceUrl,
                    ]);
                    continue;
                }

                if (! $response->successful()) {
                    $sumberGagal[] = $sourceName;
                    Log::warning('Gagal mengambil feed berita (HTTP error).', [
                        'source' => $sourceName,
                        'url' => $sourceUrl,
                        'status' => $response->status(),
                    ]);
                    continue;
                }

                try {
                    $parsedItems = $this->parseFeedXml($response->body(), $sourceName, $maxItemsPerSource);
                    if ($parsedItems === null) {
                        $sumberGagal[] = $sourceName;
                        Log::warning('Gagal mem-parsing XML feed berita.', [
                            'source' => $sourceName,
                            'url' => $sourceUrl,
                        ]);
                        continue;
                    }

                    $succeededSources++;

                    foreach ($parsedItems as $rawItem) {
                        $normalized = $this->normalizeAndFilterItem($rawItem, $sourceName, $cutoff, $now);
                        if ($normalized === null) {
                            $dilewati++;
                            continue;
                        }

                        $hash = $normalized['url_hash'];
                        if (isset($collectedByHash[$hash])) {
                            $dilewati++;
                            continue;
                        }

                        $collectedByHash[$hash] = $normalized;
                    }
                } catch (Throwable $e) {
                    $sumberGagal[] = $sourceName;
                    Log::warning('Terjadi kesalahan saat memproses XML feed berita.', [
                        'source' => $sourceName,
                        'url' => $sourceUrl,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        $baru = 0;
        $diperbarui = 0;

        if ($collectedByHash !== []) {
            $hashes = array_keys($collectedByHash);
            $existingHashes = NewsArticle::query()
                ->whereIn('url_hash', $hashes)
                ->pluck('url_hash')
                ->flip()
                ->all();

            foreach ($hashes as $hash) {
                if (isset($existingHashes[$hash])) {
                    $diperbarui++;
                } else {
                    $baru++;
                }
            }

            NewsArticle::upsert(
                array_values($collectedByHash),
                ['url_hash'],
                ['title', 'url', 'summary', 'image_url', 'source_name', 'published_at', 'fetched_at', 'updated_at']
            );
        }

        // Hapus artikel yang usianya melewati maks_umur_hari
        $dihapus = NewsArticle::query()
            ->where('published_at', '<', $cutoff)
            ->delete();

        // Perbarui penanda sinkronisasi terakhir di cache (database di lokal/Render)
        if ($succeededSources > 0 || $sources === []) {
            Cache::put(
                self::LAST_SYNC_CACHE_KEY,
                $now->toIso8601String(),
                $now->copy()->addHours(max(24, $intervalHours * 2))
            );
            Cache::forget(self::FAILED_COOLDOWN_CACHE_KEY);
        } elseif ($sumberGagal !== []) {
            // Jika seluruh sumber gagal, beri jeda singkat agar halaman tidak berulang kali menunggu timeout
            Cache::put(
                self::FAILED_COOLDOWN_CACHE_KEY,
                $now->copy()->addMinutes(2)->toIso8601String(),
                $now->copy()->addMinutes(2)
            );
        }

        return [
            'baru' => $baru,
            'diperbarui' => $diperbarui,
            'dilewati' => $dilewati,
            'dihapus' => $dihapus,
            'sumber_gagal' => $sumberGagal,
        ];
    }

    /**
     * Sinkronisasi otomatis hanya jika fitur aktif dan data sudah melewati interval kesegaran.
     *
     * - Secara bawaan ($afterResponse = false): bila tabel kosong memakai batas waktu awal (10 dtk),
     *   bila tabel sudah berisi data stale memakai batas waktu ketat halaman (6 dtk), sehingga satu
     *   kali refresh langsung menampilkan berita terbaru tanpa perlu refresh kedua.
     * - Jika $afterResponse = true dan tabel sudah berisi data: menjadwalkan sinkronisasi setelah
     *   respons dikirim melalui terminating callback.
     * - Menggunakan Cache::lock untuk mencegah sinkronisasi ganda bersamaan.
     * - Kegagalan tidak pernah melempar exception ke pengguna.
     */
    public function refreshIfStale(bool $afterResponse = false): bool
    {
        if (! config('berita.aktif', true)) {
            return false;
        }

        try {
            if (! $this->isStale()) {
                return false;
            }

            if ($this->isInFailureCooldown()) {
                return false;
            }

            $isEmpty = ! NewsArticle::query()->exists();
            $budgetSeconds = $isEmpty
                ? max(3, (int) config('berita.batas_sinkron_awal_detik', 10))
                : max(3, (int) config('berita.batas_sinkron_halaman_detik', 6));

            if ($isEmpty || ! $afterResponse) {
                $lock = Cache::lock(self::SYNC_LOCK_KEY, max(30, $budgetSeconds + 15));

                if (! $lock->get()) {
                    return false;
                }

                try {
                    if (! $this->isStale() || $this->isInFailureCooldown()) {
                        return false;
                    }

                    $this->sync($budgetSeconds);
                } finally {
                    $lock->release();
                }

                return true;
            }

            app()->terminating(function (): void {
                $this->runLockedStaleSync();
            });

            return true;
        } catch (Throwable $e) {
            Log::warning('Gagal memeriksa atau memicu pembaruan otomatis berita.', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Kembalikan interval kesegaran berita dalam menit.
     * Menggunakan interval_menit jika > 0, atau fallback ke interval_jam * 60 menit.
     */
    public function staleIntervalMinutes(): int
    {
        $minutes = (int) config('berita.interval_menit', 15);
        if ($minutes > 0) {
            return $minutes;
        }

        $hours = max(1, (int) config('berita.interval_jam', 6));

        return $hours * 60;
    }

    /**
     * Periksa apakah data berita perlu disinkronkan ulang berdasarkan staleIntervalMinutes().
     */
    public function isStale(): bool
    {
        $lastSynced = $this->lastSyncedAt();
        if ($lastSynced === null) {
            return true;
        }

        return $lastSynced->lte(now()->subMinutes($this->staleIntervalMinutes()));
    }

    /**
     * Ambil waktu sinkronisasi terakhir dari Cache (utama) dengan fallback ke kolom fetched_at DB.
     */
    public function lastSyncedAt(): ?Carbon
    {
        $cached = Cache::get(self::LAST_SYNC_CACHE_KEY);
        if (is_string($cached) && trim($cached) !== '') {
            try {
                return Carbon::parse($cached);
            } catch (Throwable) {
                // Abaikan nilai cache rusak, lanjut fallback DB
            }
        }

        $latestFetched = NewsArticle::query()->max('fetched_at');
        if ($latestFetched === null) {
            return null;
        }

        try {
            return Carbon::parse((string) $latestFetched);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Eksekusi sinkronisasi di dalam Cache::lock dengan pengecekan ulang isStale().
     */
    private function runLockedStaleSync(): bool
    {
        try {
            $lock = Cache::lock(self::SYNC_LOCK_KEY, 90);
            if (! $lock->get()) {
                return false;
            }

            try {
                if (! $this->isStale() || $this->isInFailureCooldown()) {
                    return false;
                }

                $this->sync();

                return true;
            } finally {
                $lock->release();
            }
        } catch (Throwable $e) {
            Log::warning('Sinkronisasi berita di latar belakang gagal.', [
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function isInFailureCooldown(): bool
    {
        $until = Cache::get(self::FAILED_COOLDOWN_CACHE_KEY);
        if (! is_string($until) || trim($until) === '') {
            return false;
        }

        try {
            return Carbon::parse($until)->isFuture();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Parse body XML RSS 2.0 atau Atom sederhana menjadi daftar item mentah.
     * Mengembalikan null jika XML tidak valid atau bukan RSS/Atom.
     *
     * @return ?list<array{title: string, url: string, summary: string, image_url: ?string, source_name: string, published_raw: string}>
     */
    private function parseFeedXml(string $xmlBody, string $defaultSourceName, int $maxItems): ?array
    {
        $trimmed = ltrim($xmlBody);
        if ($trimmed === '' || ! str_starts_with($trimmed, '<')) {
            return null;
        }

        $previousUseErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();

        $xml = simplexml_load_string($trimmed, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);

        libxml_clear_errors();
        libxml_use_internal_errors($previousUseErrors);

        if (! $xml instanceof SimpleXMLElement) {
            return null;
        }

        // Format RSS 2.0 (<rss><channel><item>...)
        if (isset($xml->channel)) {
            $items = [];
            $count = 0;

            if (isset($xml->channel->item)) {
                foreach ($xml->channel->item as $item) {
                    if ($count >= $maxItems) {
                        break;
                    }
                    $count++;

                    $sourceName = $defaultSourceName;
                    if (isset($item->source) && trim((string) $item->source) !== '') {
                        $sourceName = trim((string) $item->source);
                    }

                    $publishedRaw = trim((string) ($item->pubDate ?? ''));
                    if ($publishedRaw === '') {
                        $dc = $item->children('http://purl.org/dc/elements/1.1/');
                        $publishedRaw = trim((string) ($dc->date ?? ''));
                    }

                    $rawDescription = (string) ($item->description ?? '');

                    $items[] = [
                        'title' => (string) ($item->title ?? ''),
                        'url' => (string) ($item->link ?? ''),
                        'summary' => $rawDescription,
                        'image_url' => $this->extractRssImageUrl($item, $rawDescription),
                        'source_name' => $sourceName,
                        'published_raw' => $publishedRaw,
                    ];
                }
            }

            return $items;
        }

        // Format Atom (<feed><entry>...)
        $rootName = strtolower($xml->getName());
        if ($rootName === 'feed') {
            $items = [];
            $count = 0;

            $atomEntries = $xml->entry ?? [];
            foreach ($atomEntries as $entry) {
                if ($count >= $maxItems) {
                    break;
                }
                $count++;

                $linkUrl = $this->extractAtomLink($entry);
                $rawSummary = (string) ($entry->summary ?? '');
                if (trim($rawSummary) === '' && isset($entry->content)) {
                    // Ambil potongan awal saja (jangan simpan isi artikel penuh)
                    $rawSummary = mb_substr((string) $entry->content, 0, 1200);
                }

                $sourceName = $defaultSourceName;
                if (isset($entry->source->title) && trim((string) $entry->source->title) !== '') {
                    $sourceName = trim((string) $entry->source->title);
                }

                $publishedRaw = trim((string) ($entry->published ?? $entry->updated ?? ''));

                $items[] = [
                    'title' => (string) ($entry->title ?? ''),
                    'url' => $linkUrl,
                    'summary' => $rawSummary,
                    'image_url' => $this->extractAtomImageUrl($entry, $rawSummary),
                    'source_name' => $sourceName,
                    'published_raw' => $publishedRaw,
                ];
            }

            return $items;
        }

        return null;
    }

    /**
     * Ekstrak URL gambar opsional dari item RSS 2.0.
     */
    private function extractRssImageUrl(SimpleXMLElement $item, string $rawDescription): ?string
    {
        // 1. <enclosure url="..." type="image/..." /> (mis. Mongabay)
        if (isset($item->enclosure)) {
            foreach ($item->enclosure as $enclosure) {
                $type = strtolower((string) ($enclosure['type'] ?? ''));
                $url = trim((string) ($enclosure['url'] ?? ''));
                if ($url !== '' && ($type === '' || str_starts_with($type, 'image/'))) {
                    return $url;
                }
            }
        }

        // 2. <media:content> / <media:thumbnail> (Media RSS)
        $media = $item->children('http://search.yahoo.com/mrss/');
        if (isset($media->content)) {
            foreach ($media->content as $mc) {
                $url = trim((string) ($mc->attributes()?->url ?? ''));
                $medium = strtolower((string) ($mc->attributes()?->medium ?? ''));
                $type = strtolower((string) ($mc->attributes()?->type ?? ''));
                if ($url !== '' && ($medium === '' || $medium === 'image' || str_starts_with($type, 'image/'))) {
                    return $url;
                }
            }
        }
        if (isset($media->thumbnail)) {
            $url = trim((string) ($media->thumbnail->attributes()?->url ?? ''));
            if ($url !== '') {
                return $url;
            }
        }

        // 3. Elemen <img> langsung di bawah <item> (mis. Tempo RSS)
        if (isset($item->img)) {
            $imgText = trim((string) $item->img);
            if ($imgText !== '') {
                return $imgText;
            }
        }

        // 4. Tag <img src="..."> di dalam <description> (mis. Greeners.co)
        return $this->extractFirstImgSrcFromHtml($rawDescription);
    }

    /**
     * Ekstrak URL tautan artikel utama dari entri Atom.
     */
    private function extractAtomLink(SimpleXMLElement $entry): string
    {
        $fallback = '';

        if (isset($entry->link)) {
            foreach ($entry->link as $link) {
                $href = trim((string) ($link['href'] ?? ''));
                $rel = strtolower(trim((string) ($link['rel'] ?? 'alternate')));

                if ($href !== '' && ($rel === 'alternate' || $rel === '')) {
                    return $href;
                }
                if ($fallback === '' && $href !== '' && $rel !== 'enclosure') {
                    $fallback = $href;
                }
            }

            if ($fallback === '') {
                $textLink = trim((string) $entry->link);
                if ($textLink !== '') {
                    return $textLink;
                }
            }
        }

        return $fallback;
    }

    /**
     * Ekstrak URL gambar opsional dari entri Atom.
     */
    private function extractAtomImageUrl(SimpleXMLElement $entry, string $rawSummary): ?string
    {
        if (isset($entry->link)) {
            foreach ($entry->link as $link) {
                $rel = strtolower(trim((string) ($link['rel'] ?? '')));
                $type = strtolower(trim((string) ($link['type'] ?? '')));
                $href = trim((string) ($link['href'] ?? ''));

                if ($rel === 'enclosure' && $href !== '' && ($type === '' || str_starts_with($type, 'image/'))) {
                    return $href;
                }
            }
        }

        $media = $entry->children('http://search.yahoo.com/mrss/');
        if (isset($media->thumbnail)) {
            $url = trim((string) ($media->thumbnail->attributes()?->url ?? ''));
            if ($url !== '') {
                return $url;
            }
        }
        if (isset($media->content)) {
            $url = trim((string) ($media->content->attributes()?->url ?? ''));
            if ($url !== '') {
                return $url;
            }
        }

        return $this->extractFirstImgSrcFromHtml($rawSummary);
    }

    private function extractFirstImgSrcFromHtml(string $html): ?string
    {
        if ($html === '') {
            return null;
        }

        if (preg_match('/<img\b[^>]*\bsrc\s*=\s*["\']([^"\']+)["\']/i', $html, $matches) === 1) {
            return trim($matches[1]);
        }

        return null;
    }

    /**
     * Sanitasi, validasi skema URL, saring kata kunci, dan bentuk payload upsert.
     *
     * @param  array{title: string, url: string, summary: string, image_url: ?string, source_name: string, published_raw: string}  $rawItem
     * @return ?array<string, mixed>
     */
    private function normalizeAndFilterItem(array $rawItem, string $defaultSourceName, Carbon $cutoff, Carbon $fetchedAt): ?array
    {
        $url = $this->sanitizeHttpUrl($rawItem['url']);
        if ($url === null) {
            return null;
        }

        $title = $this->cleanText($rawItem['title']);
        if ($title === '') {
            return null;
        }
        if (mb_strlen($title) > self::MAX_TITLE_LENGTH) {
            $title = rtrim(mb_substr($title, 0, self::MAX_TITLE_LENGTH - 3)) . '...';
        }

        $cleanSummary = $this->cleanText($rawItem['summary']);
        $summary = $cleanSummary !== '' ? $this->truncateSummary($cleanSummary) : null;

        if (! $this->matchesKeywords($title, $cleanSummary)) {
            return null;
        }

        $publishedAt = $this->parsePublishedDate($rawItem['published_raw'], $fetchedAt);
        if ($publishedAt->lt($cutoff)) {
            return null;
        }

        $sourceName = $this->cleanText($rawItem['source_name']);
        if ($sourceName === '') {
            $sourceName = $defaultSourceName;
        }
        if (mb_strlen($sourceName) > self::MAX_TITLE_LENGTH) {
            $sourceName = mb_substr($sourceName, 0, self::MAX_TITLE_LENGTH);
        }

        $imageUrl = $rawItem['image_url'] !== null
            ? $this->sanitizeHttpUrl($rawItem['image_url'])
            : null;

        return [
            'title' => $title,
            'url' => $url,
            'url_hash' => NewsArticle::hashUrl($url),
            'summary' => $summary,
            'image_url' => $imageUrl,
            'source_name' => $sourceName,
            'published_at' => $publishedAt->toDateTimeString(),
            'fetched_at' => $fetchedAt->toDateTimeString(),
            'created_at' => $fetchedAt->toDateTimeString(),
            'updated_at' => $fetchedAt->toDateTimeString(),
        ];
    }

    /**
     * Validasi URL hanya dengan skema http atau https (tolak javascript:, data:, dll.).
     */
    public function sanitizeHttpUrl(?string $rawUrl): ?string
    {
        if ($rawUrl === null) {
            return null;
        }

        $url = trim(html_entity_decode($rawUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($url === '') {
            return null;
        }

        // Tolak karakter kontrol atau spasi mentah di skema
        if (preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return null;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($scheme) || ! in_array(strtolower($scheme), ['http', 'https'], true)) {
            return null;
        }

        if (! is_string($host) || trim($host) === '') {
            return null;
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return $url;
    }

    /**
     * Bersihkan seluruh tag HTML dan entitas HTML dari judul/ringkasan.
     */
    public function cleanText(string $raw): string
    {
        if ($raw === '') {
            return '';
        }

        // Decode dulu agar tag ter-encode (mis. &lt;script&gt;) juga dibersihkan
        $decoded = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // Hapus blok <script> dan <style> beserta isinya
        $withoutScripts = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $decoded) ?? $decoded;

        // Hapus semua tag HTML, lalu decode & strip satu kali lagi untuk keamanan ganda
        $stripped = strip_tags($withoutScripts);
        $stripped = html_entity_decode($stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $stripped = strip_tags($stripped);

        // Rapikan spasi ganda, baris baru, dan NBSP
        $normalized = preg_replace('/[\x{00A0}\s]+/u', ' ', $stripped) ?? $stripped;

        return trim($normalized);
    }

    private function truncateSummary(string $summary): string
    {
        if (mb_strlen($summary) <= self::MAX_SUMMARY_LENGTH) {
            return $summary;
        }

        $cut = mb_substr($summary, 0, self::MAX_SUMMARY_LENGTH - 3);

        // Usahakan potong di batas kata agar rapi
        $lastSpace = mb_strrpos($cut, ' ');
        if ($lastSpace !== false && $lastSpace >= 220) {
            $cut = mb_substr($cut, 0, $lastSpace);
        }

        return rtrim($cut, " \t\n\r\0\x0B.,;:-") . '...';
    }

    /**
     * Periksa apakah judul atau ringkasan mengandung minimal satu kata kunci konfigurasi.
     */
    public function matchesKeywords(string $title, string $summary): bool
    {
        $keywords = config('berita.kata_kunci', []);
        if (! is_array($keywords) || $keywords === []) {
            return true;
        }

        $haystack = mb_strtolower($title . ' ' . $summary);

        foreach ($keywords as $keyword) {
            if (! is_string($keyword)) {
                continue;
            }

            $kw = mb_strtolower(trim($keyword));
            if ($kw === '') {
                continue;
            }

            // Singkatan pendek (TPA, TPS) dicocokkan pada batas kata agar tidak cocok dengan "https"
            if (mb_strlen($kw) <= 3) {
                if (preg_match('/(?<![\pL\pN])' . preg_quote($kw, '/') . '(?![\pL\pN])/u', $haystack) === 1) {
                    return true;
                }
            } elseif (str_contains($haystack, $kw)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Parsing tanggal publikasi RSS/Atom termasuk format bulan Bahasa Indonesia (mis. "14 Des 2026").
     */
    private function parsePublishedDate(string $rawDate, Carbon $fallback): Carbon
    {
        $trimmed = trim($rawDate);
        if ($trimmed === '') {
            return $fallback->copy();
        }

        // Ganti nama/singkatan bulan Indonesia menjadi bahasa Inggris agar Carbon::parse akurat
        $normalized = preg_replace_callback(
            '/\b(' . implode('|', array_keys(self::INDONESIAN_MONTHS)) . ')\b/iu',
            static fn (array $m): string => self::INDONESIAN_MONTHS[mb_strtolower($m[1])] ?? $m[1],
            $trimmed
        ) ?? $trimmed;

        try {
            return Carbon::parse($normalized)->timezone(config('app.timezone', 'Asia/Jakarta'));
        } catch (Throwable) {
            return $fallback->copy();
        }
    }
}
