<?php

namespace Tests\Feature;

use App\Models\NewsArticle;
use App\Models\User;
use App\Services\NewsFeedService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Feature Test PBI-19 — Berita Sampah Indonesia untuk Nasabah.
 *
 * Seluruh pengujian berjalan offline menggunakan Http::fake() dan Http::preventStrayRequests().
 */
class CustomerNewsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $petugas;
    private User $nasabah;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        config([
            'berita.aktif' => true,
            'berita.interval_menit' => 15,
            'berita.interval_jam' => 6,
            'berita.http_timeout' => 5,
            'berita.batas_sinkron_awal_detik' => 10,
            'berita.batas_sinkron_halaman_detik' => 6,
            'berita.maks_item_per_sumber' => 30,
            'berita.maks_umur_hari' => 90,
            'berita.sumber' => [
                ['name' => 'Sumber Uji RSS', 'url' => 'https://feed.example.test/rss.xml'],
            ],
        ]);

        $this->admin = User::create([
            'name' => 'Admin Uji',
            'email' => 'admin.news@setorku.test',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $this->petugas = User::create([
            'name' => 'Petugas Uji',
            'email' => 'petugas.news@setorku.test',
            'password' => 'password123',
            'role' => 'petugas',
        ]);

        $this->nasabah = User::create([
            'name' => 'Nasabah Uji',
            'email' => 'nasabah.news@setorku.test',
            'password' => 'password123',
            'role' => 'nasabah',
        ]);

        $this->nasabah->customer()->create([
            'name' => 'Nasabah Uji',
            'address' => 'Jl. Malioboro No. 1, Yogyakarta',
            'phone' => '081234567890',
        ]);
    }

    public function test_valid_rss_and_atom_feeds_are_parsed_and_stored_correctly(): void
    {
        config([
            'berita.sumber' => [
                ['name' => 'Google News Uji', 'url' => 'https://feed.example.test/google.xml'],
                ['name' => 'Mongabay Uji', 'url' => 'https://feed.example.test/mongabay.xml'],
                ['name' => 'Atom Uji', 'url' => 'https://feed.example.test/atom.xml'],
            ],
        ]);

        $longSummary = str_repeat('Gerakan daur ulang plastik di berbagai daerah terus berkembang pesat. ', 8);

        $googleRss = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Google News</title>
    <item>
      <title>Bank Sampah Yogyakarta Capai Target Daur Ulang Plastik</title>
      <link>https://berita.example.test/bank-sampah-yogya</link>
      <pubDate>Mon, 14 Dec 2026 03:00:00 GMT</pubDate>
      <source url="https://jogja.example.test">Kompas Regional</source>
      <description><![CDATA[{$longSummary}]]></description>
    </item>
  </channel>
</rss>
XML;

        $mongabayRss = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>Mongabay</title>
    <item>
      <title>Penanganan Mikroplastik di Sungai Indonesia</title>
      <link>https://mongabay.example.test/mikroplastik-sungai</link>
      <pubDate>14 Des 2026 04:00:00 +0000</pubDate>
      <enclosure url="https://cdn.example.test/foto-sungai.jpg" type="image/jpeg" />
      <description><![CDATA[<p>Peneliti menyoroti limbah plastik di hulu sungai.</p>]]></description>
    </item>
  </channel>
</rss>
XML;

        $atomXml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns="http://www.w3.org/2005/Atom">
  <title>Feed Lingkungan Atom</title>
  <entry>
    <title>Inovasi Kompos Warga Kurangi Beban TPA</title>
    <link rel="alternate" href="https://atom.example.test/inovasi-kompos" />
    <published>2026-12-13T05:30:00Z</published>
    <summary>Warga mengolah sampah organik menjadi kompos rumah tangga.</summary>
  </entry>
</feed>
XML;

        Http::fake([
            'https://feed.example.test/google.xml' => Http::response($googleRss, 200),
            'https://feed.example.test/mongabay.xml' => Http::response($mongabayRss, 200),
            'https://feed.example.test/atom.xml' => Http::response($atomXml, 200),
        ]);

        $summary = app(NewsFeedService::class)->sync();

        $this->assertSame(3, $summary['baru']);
        $this->assertSame(0, $summary['diperbarui']);
        $this->assertSame(0, $summary['dilewati']);
        $this->assertSame([], $summary['sumber_gagal']);
        $this->assertDatabaseCount('news_articles', 3);

        // Nama sumber Google News diambil dari elemen <source>, ringkasan dipotong <= 300 karakter
        $googleArticle = NewsArticle::where('url_hash', NewsArticle::hashUrl('https://berita.example.test/bank-sampah-yogya'))->firstOrFail();
        $this->assertSame('Kompas Regional', $googleArticle->source_name);
        $this->assertLessThanOrEqual(300, mb_strlen((string) $googleArticle->summary));

        // Mongabay: tanggal bulan Indonesia ("14 Des 2026") & gambar <enclosure> tersimpan benar
        $mongabayArticle = NewsArticle::where('url_hash', NewsArticle::hashUrl('https://mongabay.example.test/mikroplastik-sungai'))->firstOrFail();
        $this->assertSame('Mongabay Uji', $mongabayArticle->source_name);
        $this->assertSame('https://cdn.example.test/foto-sungai.jpg', $mongabayArticle->image_url);
        $this->assertSame('2026-12-14 11:00', $mongabayArticle->published_at->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i'));

        // Atom feed tersimpan benar
        $this->assertDatabaseHas('news_articles', [
            'url_hash' => NewsArticle::hashUrl('https://atom.example.test/inovasi-kompos'),
            'source_name' => 'Atom Uji',
        ]);
    }

    public function test_double_sync_does_not_create_duplicates(): void
    {
        $rssFirst = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Pengelolaan Sampah Mandiri di Desa</title>
      <link>https://berita.example.test/sampah-desa</link>
      <pubDate>Mon, 14 Dec 2026 02:00:00 GMT</pubDate>
      <description>Program bank sampah desa berjalan efektif.</description>
    </item>
  </channel>
</rss>
XML;

        $rssSecond = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Pengelolaan Sampah Mandiri di Desa (Diperbarui)</title>
      <link>https://berita.example.test/sampah-desa</link>
      <pubDate>Mon, 14 Dec 2026 02:00:00 GMT</pubDate>
      <description>Program bank sampah desa berjalan efektif dan meluas.</description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://feed.example.test/rss.xml' => Http::sequence()
                ->push($rssFirst, 200)
                ->push($rssSecond, 200),
        ]);

        $service = app(NewsFeedService::class);

        $first = $service->sync();
        $second = $service->sync();

        $this->assertSame(1, $first['baru']);
        $this->assertSame(0, $first['diperbarui']);

        $this->assertSame(0, $second['baru']);
        $this->assertSame(1, $second['diperbarui']);

        $this->assertDatabaseCount('news_articles', 1);
        $this->assertDatabaseHas('news_articles', [
            'url_hash' => NewsArticle::hashUrl('https://berita.example.test/sampah-desa'),
            'title' => 'Pengelolaan Sampah Mandiri di Desa (Diperbarui)',
        ]);
    }

    public function test_keyword_filter_keeps_relevant_articles_and_skips_unrelated_ones(): void
    {
        $rss = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Jadwal Pertandingan Sepak Bola Liga Nusantara</title>
      <link>https://berita.example.test/bola</link>
      <pubDate>Mon, 14 Dec 2026 02:00:00 GMT</pubDate>
      <description>Kunjungi https://olahraga.example.test untuk hasil lengkap.</description>
    </item>
    <item>
      <title>Revitalisasi TPS 3R Dorong Ekonomi Sirkular Warga</title>
      <link>https://berita.example.test/tps-3r</link>
      <pubDate>Mon, 14 Dec 2026 02:30:00 GMT</pubDate>
      <description>Pemilahan residu dari rumah tangga ditingkatkan.</description>
    </item>
    <item>
      <title>Kebijakan Baru Daerah</title>
      <link>https://berita.example.test/circular</link>
      <pubDate>Mon, 14 Dec 2026 03:00:00 GMT</pubDate>
      <description>Pemerintah kota mendorong praktik circular economy di tingkat kelurahan.</description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://feed.example.test/rss.xml' => Http::response($rss, 200),
        ]);

        $summary = app(NewsFeedService::class)->sync();

        $this->assertSame(2, $summary['baru']);
        $this->assertSame(1, $summary['dilewati']);
        $this->assertDatabaseCount('news_articles', 2);
        $this->assertDatabaseMissing('news_articles', [
            'url_hash' => NewsArticle::hashUrl('https://berita.example.test/bola'),
        ]);
    }

    public function test_non_http_and_https_urls_are_rejected(): void
    {
        $rss = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Artikel Sampah Berbahaya Skema Javascript</title>
      <link>javascript:alert(1)</link>
      <pubDate>Mon, 14 Dec 2026 02:00:00 GMT</pubDate>
      <description>Berita sampah plastik.</description>
    </item>
    <item>
      <title>Artikel Sampah Skema Data</title>
      <link>data:text/html,&lt;script&gt;alert(1)&lt;/script&gt;</link>
      <pubDate>Mon, 14 Dec 2026 02:05:00 GMT</pubDate>
      <description>Berita daur ulang.</description>
    </item>
    <item>
      <title>Artikel Sampah Skema FTP</title>
      <link>ftp://files.example.test/sampah.txt</link>
      <pubDate>Mon, 14 Dec 2026 02:10:00 GMT</pubDate>
      <description>Berita bank sampah.</description>
    </item>
    <item>
      <title>Artikel Sah Dengan Gambar Skema Tidak Sah</title>
      <link>https://berita.example.test/sah-gambar-buruk</link>
      <pubDate>Mon, 14 Dec 2026 02:15:00 GMT</pubDate>
      <enclosure url="javascript:alert('img')" type="image/jpeg" />
      <description>Berita pengolahan limbah plastik yang sah.</description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://feed.example.test/rss.xml' => Http::response($rss, 200),
        ]);

        $summary = app(NewsFeedService::class)->sync();

        $this->assertSame(1, $summary['baru']);
        $this->assertSame(3, $summary['dilewati']);
        $this->assertDatabaseCount('news_articles', 1);

        $article = NewsArticle::firstOrFail();
        $this->assertSame('https://berita.example.test/sah-gambar-buruk', $article->url);
        $this->assertNull($article->image_url);
    }

    public function test_html_tags_and_entities_in_title_and_summary_are_cleaned(): void
    {
        $rss = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title><![CDATA[<b>Bank Sampah</b> &amp; &quot;Plastik&quot; <script>alert('xss')</script> Bersih]]></title>
      <link>https://berita.example.test/sanitasi-html</link>
      <pubDate>Mon, 14 Dec 2026 03:00:00 GMT</pubDate>
      <description>&lt;p&gt;Program &lt;strong&gt;daur ulang&lt;/strong&gt; &amp;amp; kompos.&lt;script&gt;evil()&lt;/script&gt;&lt;/p&gt;</description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://feed.example.test/rss.xml' => Http::response($rss, 200),
        ]);

        app(NewsFeedService::class)->sync();

        $article = NewsArticle::firstOrFail();
        $this->assertSame('Bank Sampah & "Plastik" Bersih', $article->title);
        $this->assertSame('Program daur ulang & kompos.', $article->summary);
        $this->assertStringNotContainsString('<script', $article->title);
        $this->assertStringNotContainsString('<b>', $article->title);
        $this->assertStringNotContainsString('<p>', (string) $article->summary);
        $this->assertStringNotContainsString('evil()', (string) $article->summary);
    }

    public function test_failed_sources_do_not_throw_and_preserve_existing_data(): void
    {
        $existing = NewsArticle::create([
            'title' => 'Berita Lama Pengelolaan Sampah',
            'url' => 'https://berita.example.test/lama',
            'url_hash' => NewsArticle::hashUrl('https://berita.example.test/lama'),
            'summary' => 'Artikel lama yang harus tetap tersedia.',
            'source_name' => 'Sumber Lama',
            'published_at' => now()->subDays(2),
            'fetched_at' => now()->subHours(10),
        ]);

        config([
            'berita.sumber' => [
                ['name' => 'Sumber 500', 'url' => 'https://feed.example.test/error-500'],
                ['name' => 'Sumber Timeout', 'url' => 'https://feed.example.test/timeout'],
                ['name' => 'Sumber XML Rusak', 'url' => 'https://feed.example.test/broken-xml'],
                ['name' => 'Sumber Sehat', 'url' => 'https://feed.example.test/ok.xml'],
            ],
        ]);

        $okRss = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Inisiatif Daur Ulang Plastik Baru</title>
      <link>https://berita.example.test/baru-sehat</link>
      <pubDate>Mon, 14 Dec 2026 03:00:00 GMT</pubDate>
      <description>Warga aktif memilah sampah plastik.</description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://feed.example.test/error-500' => Http::response('Internal Server Error', 500),
            'https://feed.example.test/timeout' => fn () => throw new ConnectionException('Connection timed out'),
            'https://feed.example.test/broken-xml' => Http::response('<html><body>Bukan XML RSS yang valid', 200),
            'https://feed.example.test/ok.xml' => Http::response($okRss, 200),
        ]);

        $summary = app(NewsFeedService::class)->sync();

        $this->assertSame(1, $summary['baru']);
        $this->assertSame(['Sumber 500', 'Sumber Timeout', 'Sumber XML Rusak'], $summary['sumber_gagal']);

        // Data lama tetap ada + data dari sumber sehat tersimpan
        $this->assertDatabaseHas('news_articles', ['id' => $existing->id]);
        $this->assertDatabaseHas('news_articles', [
            'url_hash' => NewsArticle::hashUrl('https://berita.example.test/baru-sehat'),
        ]);
    }

    public function test_refresh_if_stale_skips_when_fresh_and_runs_when_stale(): void
    {
        $rss = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Berita Baru Daur Ulang Sampah</title>
      <link>https://berita.example.test/baru-stale</link>
      <pubDate>Mon, 14 Dec 2026 03:00:00 GMT</pubDate>
      <description>Ringkasan berita pengelolaan sampah.</description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://feed.example.test/rss.xml' => Http::response($rss, 200),
        ]);

        // 1. Data masih baru (5 menit lalu, interval 15 menit) -> tidak boleh memanggil HTTP
        NewsArticle::create([
            'title' => 'Artikel Segar Bank Sampah',
            'url' => 'https://berita.example.test/segar',
            'url_hash' => NewsArticle::hashUrl('https://berita.example.test/segar'),
            'summary' => 'Artikel masih baru.',
            'source_name' => 'Sumber Uji',
            'published_at' => now()->subMinutes(5),
            'fetched_at' => now()->subMinutes(5),
        ]);

        $service = app(NewsFeedService::class);
        $this->assertFalse($service->refreshIfStale());
        Http::assertNothingSent();

        // 2. Data sudah stale (> 15 menit, misal 20 menit lalu) -> refreshIfStale harus memicu sinkronisasi
        NewsArticle::query()->update(['fetched_at' => now()->subMinutes(20)]);
        Cache::forget(NewsFeedService::LAST_SYNC_CACHE_KEY);

        $this->assertTrue($service->refreshIfStale());
        Http::assertSentCount(1);
        $this->assertDatabaseHas('news_articles', [
            'url_hash' => NewsArticle::hashUrl('https://berita.example.test/baru-stale'),
        ]);

        // 3. Fallback ke interval_jam saat interval_menit bernilai 0
        config([
            'berita.interval_menit' => 0,
            'berita.interval_jam' => 6,
        ]);
        $this->assertSame(360, $service->staleIntervalMinutes());

        Cache::forget(NewsFeedService::LAST_SYNC_CACHE_KEY);
        NewsArticle::query()->update(['fetched_at' => now()->subHours(2)]);
        $this->assertFalse($service->isStale());
        $this->assertFalse($service->refreshIfStale());
        Http::assertSentCount(1);

        NewsArticle::query()->update(['fetched_at' => now()->subHours(7)]);
        $this->assertTrue($service->isStale());
    }

    public function test_single_page_refresh_immediately_syncs_and_renders_latest_news_on_news_and_dashboard(): void
    {
        $rssFirst = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Berita Pertama Bank Sampah Nasional</title>
      <link>https://berita.example.test/pertama</link>
      <pubDate>Mon, 14 Dec 2026 03:00:00 GMT</pubDate>
      <description>Bank sampah membantu pengurangan sampah plastik.</description>
    </item>
  </channel>
</rss>
XML;

        $rssSecond = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Berita Kedua Langsung Tampil Saat Refresh Kompos</title>
      <link>https://berita.example.test/kedua-refresh</link>
      <pubDate>Mon, 14 Dec 2026 04:00:00 GMT</pubDate>
      <description>Pengolahan kompos di tingkat RT meningkat.</description>
    </item>
  </channel>
</rss>
XML;

        $rssThird = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Berita Ketiga Langsung Tampil Di Dashboard Sampah</title>
      <link>https://berita.example.test/ketiga-dashboard</link>
      <pubDate>Mon, 14 Dec 2026 05:00:00 GMT</pubDate>
      <description>Program daur ulang sampah rumah tangga diperluas.</description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://feed.example.test/rss.xml' => Http::sequence()
                ->push($rssFirst, 200)
                ->push($rssSecond, 200)
                ->push($rssThird, 200),
        ]);

        // 1. Tabel kosong -> kunjungan pertama ke /nasabah/berita langsung menampilkan berita hasil sinkronisasi
        $response = $this->actingAs($this->nasabah)->get(route('nasabah.berita.index'));
        $response->assertOk()
            ->assertSee('Berita Pertama Bank Sampah Nasional');
        Http::assertSentCount(1);

        // 2. Data melewati interval 15 menit -> satu kali refresh ke /nasabah/berita
        //    langsung menyinkronkan dan merender artikel baru pada respons yang sama
        NewsArticle::query()->update(['fetched_at' => now()->subMinutes(20)]);
        Cache::forget(NewsFeedService::LAST_SYNC_CACHE_KEY);

        $refreshedNews = $this->actingAs($this->nasabah)->get(route('nasabah.berita.index'));
        $refreshedNews->assertOk()
            ->assertSee('Berita Kedua Langsung Tampil Saat Refresh Kompos')
            ->assertSee('Berita Pertama Bank Sampah Nasional');
        Http::assertSentCount(2);

        // 3. Refresh ulang segera setelahnya (masih < 15 menit) tidak memanggil HTTP lagi
        $this->actingAs($this->nasabah)->get(route('nasabah.berita.index'))
            ->assertOk()
            ->assertSee('Berita Kedua Langsung Tampil Saat Refresh Kompos');
        Http::assertSentCount(2);

        // 4. Data melewati interval 15 menit lagi -> satu kali refresh ke /nasabah/dashboard
        //    langsung menampilkan artikel baru di widget Berita Terbaru
        NewsArticle::query()->update(['fetched_at' => now()->subMinutes(20)]);
        Cache::forget(NewsFeedService::LAST_SYNC_CACHE_KEY);

        $refreshedDashboard = $this->actingAs($this->nasabah)->get(route('nasabah.dashboard'));
        $refreshedDashboard->assertOk()
            ->assertSee('Berita Terbaru')
            ->assertSee('Berita Ketiga Langsung Tampil Di Dashboard Sampah');
        Http::assertSentCount(3);
    }

    public function test_artisan_command_runs_and_outputs_summary(): void
    {
        $rss = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Gerakan Pilah Sampah Plastik Sekolah</title>
      <link>https://berita.example.test/sekolah-sampah</link>
      <pubDate>Mon, 14 Dec 2026 03:00:00 GMT</pubDate>
      <description>Siswa belajar memilah sampah dan membuat kompos.</description>
    </item>
    <item>
      <title>Berita Olahraga Tidak Relevan</title>
      <link>https://berita.example.test/olahraga</link>
      <pubDate>Mon, 14 Dec 2026 03:05:00 GMT</pubDate>
      <description>Pertandingan bulu tangkis akhir pekan.</description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://feed.example.test/rss.xml' => Http::response($rss, 200),
        ]);

        $this->artisan('berita:sinkronisasi')
            ->expectsOutputToContain('Sinkronisasi berita selesai.')
            ->expectsOutputToContain('Baru: 1 | Diperbarui: 0 | Dilewati: 1 | Dihapus: 0')
            ->expectsOutputToContain('Sumber gagal: tidak ada')
            ->assertExitCode(0);

        // Menjalankan ulang tanpa --force saat data masih segar -> dilewati
        $this->artisan('berita:sinkronisasi')
            ->expectsOutputToContain('Data berita masih terbaru')
            ->assertExitCode(0);

        // Menjalankan dengan --force -> memaksa sinkronisasi dan memperbarui artikel
        $this->artisan('berita:sinkronisasi', ['--force' => true])
            ->expectsOutputToContain('Baru: 0 | Diperbarui: 1 | Dilewati: 1 | Dihapus: 0')
            ->assertExitCode(0);
    }

    public function test_access_control_allows_only_nasabah_and_renders_cards_pagination_and_dashboard_widget(): void
    {
        // Guest diarahkan ke login
        $this->get(route('nasabah.berita.index'))->assertRedirect(route('login'));

        // Admin & Petugas ditolak (403)
        $this->actingAs($this->admin)->get(route('nasabah.berita.index'))->assertForbidden();
        $this->actingAs($this->petugas)->get(route('nasabah.berita.index'))->assertForbidden();

        // Buat 11 artikel segar (tidak memicu HTTP) untuk menguji paginasi 9/halaman & widget 3 item
        $base = Carbon::create(2026, 12, 14, 1, 0, 0, 'UTC'); // 08:00 WIB
        for ($i = 1; $i <= 11; $i++) {
            NewsArticle::create([
                'title' => "Berita Sampah Ke-{$i}",
                'url' => "https://berita.example.test/artikel-{$i}",
                'url_hash' => NewsArticle::hashUrl("https://berita.example.test/artikel-{$i}"),
                'summary' => "Ringkasan berita daur ulang sampah ke-{$i}.",
                'image_url' => $i === 11 ? 'https://cdn.example.test/img-11.jpg' : null,
                'source_name' => 'Media Lingkungan',
                'published_at' => $base->copy()->addMinutes($i),
                'fetched_at' => now(),
            ]);
        }

        // Nasabah mendapat 200 dengan layout ui-nasabah, 9 item di halaman 1, atribut aman, zona waktu WIB, dan catatan pihak ketiga
        $page1 = $this->actingAs($this->nasabah)->get(route('nasabah.berita.index'));
        $page1->assertOk()
            ->assertSee('sk-nasabah-header', false)
            ->assertSee('Berita Sampah Indonesia')
            ->assertSee('Berita Sampah Ke-11')
            ->assertSee('Berita Sampah Ke-3')
            ->assertDontSee('Berita Sampah Ke-2')
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee('WIB')
            ->assertSee('pihak ketiga');

        // Halaman 2 berisi 2 item tersisa
        $page2 = $this->actingAs($this->nasabah)->get(route('nasabah.berita.index', ['page' => 2]));
        $page2->assertOk()
            ->assertSee('Berita Sampah Ke-2')
            ->assertSee('Berita Sampah Ke-1')
            ->assertDontSee('Berita Sampah Ke-11');

        // Dashboard nasabah menampilkan widget "Berita Terbaru" dengan tepat 3 item terbaru + tautan "Lihat semua"
        $dashboard = $this->actingAs($this->nasabah)->get(route('nasabah.dashboard'));
        $dashboard->assertOk()
            ->assertSee('Berita Terbaru')
            ->assertSee('Lihat semua')
            ->assertSee(route('nasabah.berita.index'), false)
            ->assertSee('Berita Sampah Ke-11')
            ->assertSee('Berita Sampah Ke-10')
            ->assertSee('Berita Sampah Ke-9')
            ->assertDontSee('Berita Sampah Ke-8');

        $this->assertCount(3, $dashboard->viewData('latestNews'));
        Http::assertNothingSent();
    }

    public function test_empty_state_is_displayed_when_table_is_empty_even_if_feeds_fail(): void
    {
        Http::fake([
            'https://feed.example.test/rss.xml' => Http::response('Service Unavailable', 503),
        ]);

        $response = $this->actingAs($this->nasabah)->get(route('nasabah.berita.index'));

        $response->assertOk()
            ->assertSee('Belum ada berita. Berita akan dimuat otomatis, coba lagi beberapa saat.')
            ->assertSee('pihak ketiga');

        $this->assertDatabaseCount('news_articles', 0);
    }

    public function test_articles_older_than_max_age_days_are_pruned_on_sync(): void
    {
        config(['berita.maks_umur_hari' => 90]);

        $expired = NewsArticle::create([
            'title' => 'Berita Sampah Kedaluwarsa 95 Hari',
            'url' => 'https://berita.example.test/expired-95',
            'url_hash' => NewsArticle::hashUrl('https://berita.example.test/expired-95'),
            'summary' => 'Artikel sangat lama.',
            'source_name' => 'Sumber Uji',
            'published_at' => now()->subDays(95),
            'fetched_at' => now()->subDays(10),
        ]);

        $recent = NewsArticle::create([
            'title' => 'Berita Sampah Baru 5 Hari',
            'url' => 'https://berita.example.test/recent-5',
            'url_hash' => NewsArticle::hashUrl('https://berita.example.test/recent-5'),
            'summary' => 'Artikel masih relevan.',
            'source_name' => 'Sumber Uji',
            'published_at' => now()->subDays(5),
            'fetched_at' => now()->subDays(1),
        ]);

        $tooOldFeedDate = now()->subDays(120)->toRfc2822String();
        $freshFeedDate = now()->subHours(2)->toRfc2822String();

        $rss = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Item Feed Terlalu Lama Tentang Sampah</title>
      <link>https://berita.example.test/feed-120-hari</link>
      <pubDate>{$tooOldFeedDate}</pubDate>
      <description>Berita sampah lama.</description>
    </item>
    <item>
      <title>Item Feed Terbaru Tentang Daur Ulang</title>
      <link>https://berita.example.test/feed-segar</link>
      <pubDate>{$freshFeedDate}</pubDate>
      <description>Berita daur ulang terbaru.</description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://feed.example.test/rss.xml' => Http::response($rss, 200),
        ]);

        $summary = app(NewsFeedService::class)->sync();

        $this->assertSame(1, $summary['baru']);
        $this->assertSame(1, $summary['dilewati']);
        $this->assertSame(1, $summary['dihapus']);

        $this->assertDatabaseMissing('news_articles', ['id' => $expired->id]);
        $this->assertDatabaseMissing('news_articles', [
            'url_hash' => NewsArticle::hashUrl('https://berita.example.test/feed-120-hari'),
        ]);
        $this->assertDatabaseHas('news_articles', ['id' => $recent->id]);
        $this->assertDatabaseHas('news_articles', [
            'url_hash' => NewsArticle::hashUrl('https://berita.example.test/feed-segar'),
        ]);
    }

    public function test_blade_escapes_html_and_converts_dates_to_asia_jakarta_in_view(): void
    {
        $previousTz = date_default_timezone_get();
        config(['app.timezone' => 'UTC']);
        date_default_timezone_set('UTC');

        try {
            NewsArticle::create([
                'title' => 'Berita <script>alert("xss")</script> Sampah',
                'url' => 'https://berita.example.test/escape-uji',
                'url_hash' => NewsArticle::hashUrl('https://berita.example.test/escape-uji'),
                'summary' => 'Ringkasan <img src=x onerror=alert(1)> daur ulang.',
                'source_name' => 'Sumber <b>Uji</b>',
                'published_at' => Carbon::create(2026, 12, 14, 2, 30, 0, 'UTC'),
                'fetched_at' => now(),
            ]);

            // 02:30 UTC harus tampil sebagai 09:30 WIB setelah konversi Asia/Jakarta di view
            $newsResponse = $this->actingAs($this->nasabah)->get(route('nasabah.berita.index'));
            $newsResponse->assertOk()
                ->assertDontSee('<script>alert("xss")</script>', false)
                ->assertDontSee('<img src=x onerror=alert(1)>', false)
                ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
                ->assertSee('09:30 WIB');

            $dashboardResponse = $this->actingAs($this->nasabah)->get(route('nasabah.dashboard'));
            $dashboardResponse->assertOk()
                ->assertDontSee('<script>alert("xss")</script>', false)
                ->assertSee('09:30 WIB');

            Http::assertNothingSent();
        } finally {
            date_default_timezone_set($previousTz);
        }
    }

    public function test_cache_lock_prevents_concurrent_duplicate_sync(): void
    {
        $rss = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Berita Lock Bank Sampah</title>
      <link>https://berita.example.test/lock-test</link>
      <pubDate>Mon, 14 Dec 2026 03:00:00 GMT</pubDate>
      <description>Pengujian kunci sinkronisasi sampah.</description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'https://feed.example.test/rss.xml' => Http::response($rss, 200),
        ]);

        $lock = Cache::lock(NewsFeedService::SYNC_LOCK_KEY, 60);
        $this->assertTrue($lock->get());

        try {
            $service = app(NewsFeedService::class);
            $this->assertFalse($service->refreshIfStale());
            Http::assertNothingSent();
        } finally {
            $lock->release();
        }

        $this->assertTrue(app(NewsFeedService::class)->refreshIfStale());
        Http::assertSentCount(1);
    }
}
