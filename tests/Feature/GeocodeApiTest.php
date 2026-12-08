<?php

namespace Tests\Feature;

use App\Http\Controllers\GeocodeController;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Services\GoogleAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Feature Test Fitur 3 (Pencarian Lokasi Peta — Proxy Nominatim + Fallback Photon):
 * - Validasi input q (wajib, min 3, max 150) tanpa memanggil layanan eksternal.
 * - Parameter Nominatim: addressdetails=1, namedetails=1, countrycodes=id, limit=5,
 *   header User-Agent SetorKu & Accept-Language sesuai locale, serta bias viewbox + bounded=0.
 * - Fallback bertingkat: Nominatim (biased) -> Nominatim (unbiased) -> Photon (dinormalkan).
 * - Respons sukses di-cache 24 jam (Cache::remember); error/timeout tidak di-cache.
 * - Rate limit (throttle:30,1) terpasang dan mengembalikan 429 saat terlampaui.
 * - Komponen pencarian peta dan pesan hasil kosong yang membantu terpasang di seluruh form peta.
 */
class GeocodeApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Http::preventStrayRequests();
    }

    public function test_geocode_validates_query_length_and_never_calls_upstream_on_invalid_input(): void
    {
        Http::fake();

        // Kosong -> 422 (ID)
        $this->getJson(route('api.geocode'))
            ->assertStatus(422)
            ->assertJsonPath('results', [])
            ->assertJsonValidationErrors('q');

        // Kurang dari 3 karakter (termasuk spasi di tepi) -> 422
        $this->getJson(route('api.geocode', ['q' => '  ab  ']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('q');

        // Lebih dari 150 karakter -> 422
        $this->getJson(route('api.geocode', ['q' => str_repeat('a', 151)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('q');

        // Pesan validasi ikut locale EN
        $this->withSession([SetLocale::SESSION_KEY => 'en'])
            ->getJson(route('api.geocode', ['q' => 'ab']))
            ->assertStatus(422)
            ->assertJsonPath('message', 'The search query field must be at least 3 characters.');

        Http::assertNothingSent();
    }

    public function test_geocode_proxies_nominatim_with_addressdetails_namedetails_and_caches_normalized_results(): void
    {
        Http::fake([
            GeocodeController::NOMINATIM_ENDPOINT . '*' => Http::response([
                [
                    'name' => 'Tugu Pal Putih Yogyakarta',
                    'category' => 'historic',
                    'type' => 'monument',
                    'addresstype' => 'historic',
                    'display_name' => 'Tugu Pal Putih Yogyakarta, Jalan Pangeran Mangkubumi, Gowongan, Jetis, Kota Yogyakarta, Daerah Istimewa Yogyakarta, 55232, Indonesia',
                    'lat' => '-7.7828890',
                    'lon' => '110.3670830',
                    'namedetails' => [
                        'name' => 'Tugu Pal Putih Yogyakarta',
                    ],
                    'address' => [
                        'road' => 'Jalan Pangeran Mangkubumi',
                        'suburb' => 'Gowongan',
                        'city_district' => 'Jetis',
                        'city' => 'Kota Yogyakarta',
                        'state' => 'Daerah Istimewa Yogyakarta',
                    ],
                ],
                [
                    'name' => 'Jalan Malioboro',
                    'category' => 'highway',
                    'type' => 'secondary',
                    'addresstype' => 'road',
                    'display_name' => 'Jalan Malioboro, Sosromenduran, Gedongtengen, Kota Yogyakarta, Indonesia',
                    'lat' => '-7.7925764',
                    'lon' => '110.3658432',
                    'address' => [
                        'road' => 'Jalan Malioboro',
                        'suburb' => 'Sosromenduran',
                        'city_district' => 'Gedongtengen',
                        'city' => 'Kota Yogyakarta',
                    ],
                ],
            ], 200),
        ]);

        $first = $this->getJson(route('api.geocode', ['q' => 'Tugu Yogyakarta']));

        $first->assertOk()
            ->assertJsonPath('query', 'Tugu Yogyakarta')
            ->assertJsonPath('locale', 'id')
            ->assertJsonCount(2, 'results')
            ->assertJsonPath('results.0.title', 'Tugu Pal Putih Yogyakarta')
            ->assertJsonPath('results.0.subtitle', 'Jalan Pangeran Mangkubumi, Gowongan, Jetis, Kota Yogyakarta')
            ->assertJsonPath('results.0.kind', 'place')
            ->assertJsonPath('results.0.kind_label', 'Tempat')
            ->assertJsonPath('results.0.source', 'nominatim')
            ->assertJsonPath('results.0.lat', -7.782889)
            ->assertJsonPath('results.0.lon', 110.367083)
            ->assertJsonPath('results.1.title', 'Jalan Malioboro')
            ->assertJsonPath('results.1.kind', 'street')
            ->assertJsonPath('results.1.kind_label', 'Jalan');

        Http::assertSent(function (HttpClientRequest $request): bool {
            $query = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return str_starts_with($request->url(), GeocodeController::NOMINATIM_ENDPOINT)
                && str_contains($request->header('User-Agent')[0] ?? '', 'SetorKu')
                && ($request->header('Accept-Language')[0] ?? '') === 'id'
                && ($query['countrycodes'] ?? null) === 'id'
                && ($query['limit'] ?? null) === '5'
                && ($query['format'] ?? null) === 'jsonv2'
                && ($query['addressdetails'] ?? null) === '1'
                && ($query['namedetails'] ?? null) === '1'
                && ! array_key_exists('featuretype', $query)
                && ($query['q'] ?? null) === 'Tugu Yogyakarta';
        });

        // Panggilan kedua dengan normalisasi huruf/spasi sama harus dilayani dari cache
        $this->getJson(route('api.geocode', ['q' => '  tugu   yogyakarta  ']))
            ->assertOk()
            ->assertJsonCount(2, 'results')
            ->assertJsonPath('results.0.title', 'Tugu Pal Putih Yogyakarta');

        Http::assertSentCount(1);
    }

    public function test_geocode_sends_viewbox_bias_with_bounded_zero_to_nominatim(): void
    {
        Http::fake([
            GeocodeController::NOMINATIM_ENDPOINT . '*' => Http::response([
                [
                    'name' => 'Jalan Malioboro',
                    'category' => 'highway',
                    'type' => 'secondary',
                    'display_name' => 'Jalan Malioboro, Suryatmajan, Kota Yogyakarta, Indonesia',
                    'lat' => '-7.7925764',
                    'lon' => '110.3658432',
                    'address' => [
                        'road' => 'Jalan Malioboro',
                        'suburb' => 'Suryatmajan',
                        'city' => 'Kota Yogyakarta',
                    ],
                ],
            ], 200),
        ]);

        $this->getJson(route('api.geocode', [
            'q' => 'Jalan Malioboro',
            'viewbox' => '110.25,-7.68,110.48,-7.90',
            'lat' => '-7.7971',
            'lng' => '110.3705',
        ]))
            ->assertOk()
            ->assertJsonPath('results.0.title', 'Jalan Malioboro')
            ->assertJsonPath('results.0.subtitle', 'Suryatmajan, Kota Yogyakarta');

        Http::assertSent(function (HttpClientRequest $request): bool {
            $query = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return str_starts_with($request->url(), GeocodeController::NOMINATIM_ENDPOINT)
                && ($query['viewbox'] ?? null) === '110.2500,-7.6800,110.4800,-7.9000'
                && ($query['bounded'] ?? null) === '0'
                && ($query['namedetails'] ?? null) === '1'
                && ($query['addressdetails'] ?? null) === '1';
        });

        Http::assertSentCount(1);
    }

    public function test_geocode_retries_nominatim_without_bias_when_biased_search_is_empty(): void
    {
        Http::fake([
            GeocodeController::NOMINATIM_ENDPOINT . '*' => Http::sequence()
                ->push([], 200)
                ->push([
                    [
                        'name' => 'Condongcatur',
                        'category' => 'boundary',
                        'type' => 'administrative',
                        'addresstype' => 'village',
                        'display_name' => 'Condongcatur, Depok, Sleman, Daerah Istimewa Yogyakarta, Indonesia',
                        'lat' => '-7.7569000',
                        'lon' => '110.4021000',
                        'address' => [
                            'village' => 'Condongcatur',
                            'municipality' => 'Depok',
                            'county' => 'Sleman',
                            'state' => 'Daerah Istimewa Yogyakarta',
                        ],
                    ],
                ], 200),
        ]);

        $this->getJson(route('api.geocode', [
            'q' => 'Condongcatur',
            'viewbox' => '106.70,-6.10,106.95,-6.35',
        ]))
            ->assertOk()
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.title', 'Condongcatur')
            ->assertJsonPath('results.0.kind', 'village')
            ->assertJsonPath('results.0.kind_label', 'Desa/Kelurahan')
            ->assertJsonPath('results.0.source', 'nominatim');

        $sent = Http::recorded();
        $this->assertCount(2, $sent);

        parse_str((string) parse_url($sent[0][0]->url(), PHP_URL_QUERY), $firstQuery);
        parse_str((string) parse_url($sent[1][0]->url(), PHP_URL_QUERY), $secondQuery);

        $this->assertSame('106.7000,-6.1000,106.9500,-6.3500', $firstQuery['viewbox'] ?? null);
        $this->assertSame('0', $firstQuery['bounded'] ?? null);
        $this->assertArrayNotHasKey('viewbox', $secondQuery);
        $this->assertArrayNotHasKey('bounded', $secondQuery);
    }

    public function test_geocode_falls_back_to_photon_and_normalizes_results_when_nominatim_returns_empty(): void
    {
        Http::fake([
            GeocodeController::NOMINATIM_ENDPOINT . '*' => Http::response([], 200),
            GeocodeController::PHOTON_ENDPOINT . '*' => Http::response([
                'type' => 'FeatureCollection',
                'features' => [
                    [
                        'type' => 'Feature',
                        'geometry' => [
                            'type' => 'Point',
                            'coordinates' => [110.3895123, -7.7681234],
                        ],
                        'properties' => [
                            'name' => 'Mie Gacoan Gejayan',
                            'osm_key' => 'amenity',
                            'osm_value' => 'restaurant',
                            'type' => 'house',
                            'street' => 'Jalan Affandi',
                            'district' => 'Depok',
                            'city' => 'Sleman',
                            'state' => 'Daerah Istimewa Yogyakarta',
                            'countrycode' => 'ID',
                        ],
                    ],
                    [
                        'type' => 'Feature',
                        'geometry' => [
                            'type' => 'Point',
                            'coordinates' => [103.8198, 1.3521],
                        ],
                        'properties' => [
                            'name' => 'Should Be Filtered Non-Indonesia',
                            'osm_key' => 'amenity',
                            'osm_value' => 'restaurant',
                            'countrycode' => 'SG',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->getJson(route('api.geocode', [
            'q' => 'Mie Gacoan Gejayan',
            'viewbox' => '110.25,-7.68,110.48,-7.90',
            'lat' => '-7.7971',
            'lng' => '110.3705',
        ]));

        $response->assertOk()
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.title', 'Mie Gacoan Gejayan')
            ->assertJsonPath('results.0.subtitle', 'Jalan Affandi, Depok, Sleman, Daerah Istimewa Yogyakarta')
            ->assertJsonPath('results.0.kind', 'place')
            ->assertJsonPath('results.0.kind_label', 'Tempat')
            ->assertJsonPath('results.0.display_name', 'Mie Gacoan Gejayan, Jalan Affandi, Depok, Sleman, Daerah Istimewa Yogyakarta')
            ->assertJsonPath('results.0.lat', -7.7681234)
            ->assertJsonPath('results.0.lon', 110.3895123)
            ->assertJsonPath('results.0.source', 'photon');

        // 3 panggilan: Nominatim biased -> Nominatim unbiased -> Photon
        Http::assertSentCount(3);

        Http::assertSent(function (HttpClientRequest $request): bool {
            if (! str_starts_with($request->url(), GeocodeController::PHOTON_ENDPOINT)) {
                return false;
            }
            $query = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return ($query['q'] ?? null) === 'Mie Gacoan Gejayan'
                && ($query['limit'] ?? null) === '5'
                && ($query['bbox'] ?? null) === GeocodeController::INDONESIA_BBOX
                && ($query['lat'] ?? null) === '-7.7971'
                && ($query['lon'] ?? null) === '110.3705'
                && ! array_key_exists('lang', $query); // Tidak mengirim lang=id karena Photon menolak id
        });

        // Panggilan kedua dengan query & area sama harus dari cache (tetap 3 request)
        $this->getJson(route('api.geocode', [
            'q' => 'mie gacoan gejayan',
            'viewbox' => '110.25,-7.68,110.48,-7.90',
            'lat' => '-7.7971',
            'lng' => '110.3705',
        ]))->assertOk()->assertJsonPath('results.0.source', 'photon');

        Http::assertSentCount(3);
    }

    public function test_geocode_respects_english_locale_for_kind_labels_and_photon_lang(): void
    {
        Http::fake([
            GeocodeController::NOMINATIM_ENDPOINT . '*' => Http::response([], 200),
            GeocodeController::PHOTON_ENDPOINT . '*' => Http::response([
                'type' => 'FeatureCollection',
                'features' => [
                    [
                        'type' => 'Feature',
                        'geometry' => [
                            'type' => 'Point',
                            'coordinates' => [110.367083, -7.782889],
                        ],
                        'properties' => [
                            'name' => 'Tugu Monument',
                            'osm_key' => 'historic',
                            'osm_value' => 'monument',
                            'city' => 'Yogyakarta',
                            'countrycode' => 'ID',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->withSession([SetLocale::SESSION_KEY => 'en'])
            ->getJson(route('api.geocode', ['q' => 'Tugu Monument']))
            ->assertOk()
            ->assertJsonPath('locale', 'en')
            ->assertJsonPath('results.0.kind', 'place')
            ->assertJsonPath('results.0.kind_label', 'Place')
            ->assertJsonPath('results.0.source', 'photon');

        Http::assertSent(function (HttpClientRequest $request): bool {
            if (! str_starts_with($request->url(), GeocodeController::PHOTON_ENDPOINT)) {
                return false;
            }
            $query = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return ($query['lang'] ?? null) === 'en';
        });
    }

    public function test_geocode_handles_empty_results_across_all_providers(): void
    {
        Http::fake([
            GeocodeController::NOMINATIM_ENDPOINT . '*' => Http::response([], 200),
            GeocodeController::PHOTON_ENDPOINT . '*' => Http::response([
                'type' => 'FeatureCollection',
                'features' => [],
            ], 200),
        ]);

        $this->getJson(route('api.geocode', ['q' => 'TempatTidakPernahAdaXYZ123']))
            ->assertOk()
            ->assertJsonPath('results', []);

        // Nominatim (unbiased) + Photon -> 2 panggilan, kemudian hasil kosong di-cache
        Http::assertSentCount(2);

        $this->getJson(route('api.geocode', ['q' => 'TempatTidakPernahAdaXYZ123']))
            ->assertOk()
            ->assertJsonPath('results', []);

        Http::assertSentCount(2);
    }

    public function test_geocode_falls_back_to_photon_when_nominatim_fails_with_503(): void
    {
        Http::fake([
            GeocodeController::NOMINATIM_ENDPOINT . '*' => Http::response('Service Unavailable', 503),
            GeocodeController::PHOTON_ENDPOINT . '*' => Http::response([
                'type' => 'FeatureCollection',
                'features' => [
                    [
                        'type' => 'Feature',
                        'geometry' => [
                            'type' => 'Point',
                            'coordinates' => [110.3658, -7.7928],
                        ],
                        'properties' => [
                            'name' => 'Pasar Beringharjo',
                            'osm_key' => 'amenity',
                            'osm_value' => 'marketplace',
                            'city' => 'Yogyakarta',
                            'countrycode' => 'ID',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->getJson(route('api.geocode', ['q' => 'Pasar Beringharjo']))
            ->assertOk()
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.title', 'Pasar Beringharjo')
            ->assertJsonPath('results.0.source', 'photon');
    }

    public function test_geocode_returns_friendly_error_when_all_providers_fail_without_caching(): void
    {
        Http::fake([
            GeocodeController::NOMINATIM_ENDPOINT . '*' => Http::sequence()
                ->push('Service Unavailable', 503)
                ->whenEmpty(Http::response([
                    [
                        'name' => 'Tugu Yogyakarta',
                        'category' => 'historic',
                        'type' => 'monument',
                        'display_name' => 'Tugu Yogyakarta, Indonesia',
                        'lat' => '-7.7828890',
                        'lon' => '110.3670830',
                    ],
                ], 200)),
            GeocodeController::PHOTON_ENDPOINT . '*' => Http::response('Bad Gateway', 502),
        ]);

        // Semua provider gagal -> JSON 503 ramah, tidak di-cache
        $this->getJson(route('api.geocode', ['q' => 'Tugu Yogyakarta']))
            ->assertStatus(503)
            ->assertJsonPath('message', __('app.map.search_error'))
            ->assertJsonPath('results', []);

        // Panggilan berikutnya setelah Nominatim pulih -> memanggil ulang dan berhasil
        $this->getJson(route('api.geocode', ['q' => 'Tugu Yogyakarta']))
            ->assertOk()
            ->assertJsonCount(1, 'results')
            ->assertJsonPath('results.0.title', 'Tugu Yogyakarta');
    }

    public function test_geocode_handles_connection_exception_across_all_providers_gracefully(): void
    {
        Http::fake([
            GeocodeController::NOMINATIM_ENDPOINT . '*' => function (): never {
                throw new ConnectionException('Nominatim timed out');
            },
            GeocodeController::PHOTON_ENDPOINT . '*' => function (): never {
                throw new ConnectionException('Photon timed out');
            },
        ]);

        $this->withSession([SetLocale::SESSION_KEY => 'en'])
            ->getJson(route('api.geocode', ['q' => 'Alun Alun Kidul']))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Unable to reach the location search service. Check your internet connection and try again.')
            ->assertJsonPath('results', []);
    }

    public function test_geocode_route_has_throttle_middleware_and_blocks_excess_requests(): void
    {
        $route = Route::getRoutes()->getByName('api.geocode');
        $this->assertNotNull($route);
        $this->assertContains('throttle:30,1', $route->gatherMiddleware());

        Http::fake([
            GeocodeController::NOMINATIM_ENDPOINT . '*' => Http::response([], 200),
            GeocodeController::PHOTON_ENDPOINT . '*' => Http::response(['features' => []], 200),
        ]);

        for ($i = 0; $i < 30; $i++) {
            $this->getJson(route('api.geocode', ['q' => 'Yogyakarta']))->assertOk();
        }

        // Permintaan ke-31 dalam 1 menit harus terkena rate limit 429
        $this->getJson(route('api.geocode', ['q' => 'Yogyakarta']))->assertStatus(429);
    }

    public function test_map_search_box_and_helpful_empty_message_render_on_all_interactive_map_forms(): void
    {
        $admin = User::create([
            'name' => 'Admin Peta',
            'email' => 'admin.mapsearch@test.com',
            'password' => 'password123',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $nasabah = User::create([
            'name' => 'Nasabah Peta',
            'email' => 'nasabah.mapsearch@test.com',
            'password' => 'password123',
            'role' => 'nasabah',
            'is_active' => true,
        ]);
        $customer = $nasabah->customer()->create([
            'name' => 'Nasabah Peta',
            'phone' => '081234567890',
            'address' => 'Jl. Malioboro No. 1, Yogyakarta',
            'latitude' => -7.7928000,
            'longitude' => 110.3658000,
        ]);

        // 1. Form Tambah & Ubah Nasabah (Admin)
        $this->actingAs($admin)->get(route('admin.nasabah.create'))
            ->assertOk()
            ->assertSee('data-map-search', false)
            ->assertSee('js/map-search.js', false)
            ->assertSee(route('api.geocode'), false)
            ->assertSee('Lokasi tidak ditemukan. Coba nama jalan, desa, atau kecamatan terdekat, atau klik langsung pada peta.');

        $this->actingAs($admin)->get(route('admin.nasabah.edit', $customer))
            ->assertOk()
            ->assertSee('data-map-search', false)
            ->assertSee('js/map-search.js', false);

        // 2. Form Pengajuan Penjemputan (Nasabah) — juga cek pesan kosong bahasa EN
        $this->actingAs($nasabah)
            ->withSession([SetLocale::SESSION_KEY => 'en'])
            ->get(route('nasabah.penjemputan.create'))
            ->assertOk()
            ->assertSee('data-map-search', false)
            ->assertSee('js/map-search.js', false)
            ->assertSee(route('api.geocode'), false)
            ->assertSee('Location not found. Try a nearby street, village, or district name, or click directly on the map.');

        // 3. Form Ubah Profil (Nasabah)
        $this->actingAs($nasabah)->get(route('nasabah.profil.ubah'))
            ->assertOk()
            ->assertSee('data-map-search', false)
            ->assertSee('js/map-search.js', false);

        // 4. Form Lengkapi Pendaftaran Google (Guest dengan pending session)
        auth()->logout();
        $this->withSession([
            GoogleAuthService::PENDING_SESSION_KEY => [
                'google_id' => 'gid-search-001',
                'email' => 'calon.search@gmail.com',
                'name' => 'Calon Nasabah Search',
                'expires_at' => now()->addMinutes(15)->getTimestamp(),
            ],
        ])->get(route('google.register.form'))
            ->assertOk()
            ->assertSee('data-map-search', false)
            ->assertSee('js/map-search.js', false);
    }
}
