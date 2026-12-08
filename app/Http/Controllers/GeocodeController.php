<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * Proxy pencarian lokasi ke Nominatim (OpenStreetMap) + fallback Photon — Fitur 3.
 *
 * Strategi bertingkat (tanpa API key, seluruhnya berbasis data OSM):
 * 1. Nominatim dengan addressdetails=1, namedetails=1, dan bias viewbox (bounded=0) jika dikirim peta.
 * 2. Jika kosong dan tadi memakai bias, ulangi Nominatim tanpa bias.
 * 3. Jika masih kosong (atau Nominatim gagal), fallback ke Photon (https://photon.komoot.io/api/)
 *    dengan bbox Indonesia dan bias pusat peta (lat/lon), lalu dinormalkan ke format seragam.
 *
 * Dilengkapi cache 24 jam (Cache::remember), throttle di route, validasi q (3..150),
 * serta penanganan error ramah tanpa meng-cache kegagalan jaringan.
 */
class GeocodeController extends Controller
{
    public const CACHE_TTL_HOURS = 24;

    public const NOMINATIM_ENDPOINT = 'https://nominatim.openstreetmap.org/search';

    public const PHOTON_ENDPOINT = 'https://photon.komoot.io/api/';

    public const INDONESIA_BBOX = '95.0,-11.0,141.0,6.0';

    /** @var array<int, string> */
    private const POI_CATEGORIES = [
        'amenity',
        'shop',
        'tourism',
        'leisure',
        'historic',
        'building',
        'office',
        'healthcare',
        'railway',
        'aeroway',
        'public_transport',
        'craft',
        'club',
        'man_made',
        'natural',
        'sport',
        'emergency',
        'military',
        'landuse',
    ];

    /** @var array<int, string> */
    private const VILLAGE_TYPES = [
        'village',
        'hamlet',
        'suburb',
        'quarter',
        'neighbourhood',
        'isolated_dwelling',
        'locality',
    ];

    /** @var array<int, string> */
    private const DISTRICT_TYPES = [
        'city_district',
        'district',
        'municipality',
        'subdistrict',
    ];

    /** @var array<int, string> */
    private const CITY_TYPES = [
        'city',
        'town',
        'county',
        'state',
        'province',
        'regency',
    ];

    public function search(Request $request): JsonResponse
    {
        $rawQuery = $request->query('q');
        $trimmedQuery = is_string($rawQuery) ? trim($rawQuery) : $rawQuery;

        $validator = Validator::make(
            ['q' => $trimmedQuery],
            ['q' => ['required', 'string', 'min:3', 'max:150']]
        );

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first('q'),
                'errors' => $validator->errors()->toArray(),
                'results' => [],
            ], 422);
        }

        $query = (string) $trimmedQuery;
        $locale = in_array(app()->getLocale(), SetLocale::SUPPORTED, true)
            ? app()->getLocale()
            : SetLocale::DEFAULT_LOCALE;

        $bias = $this->resolveLocationBias($request);

        $normalized = mb_strtolower(preg_replace('/\s+/', ' ', $query) ?? $query);
        $biasBucket = $bias['center'] !== null
            ? sprintf('%.1f,%.1f', $bias['center']['lat'], $bias['center']['lon'])
            : 'global';
        $cacheKey = 'geocode:v2:' . $locale . ':' . $biasBucket . ':' . sha1($normalized);

        try {
            $results = Cache::remember(
                $cacheKey,
                now()->addHours(self::CACHE_TTL_HOURS),
                fn (): array => $this->resolveWithFallback($query, $locale, $bias['viewbox'], $bias['center'])
            );
        } catch (ConnectionException|RuntimeException $e) {
            return response()->json([
                'message' => __('app.map.search_error'),
                'results' => [],
            ], 503);
        }

        return response()->json([
            'query' => $query,
            'locale' => $locale,
            'results' => $results,
        ]);
    }

    /**
     * Parsing parameter bias lokasi opsional: viewbox (west,north,east,south) dan/atau lat,lng.
     * Parameter tidak valid diabaikan secara aman agar pencarian utama tetap berjalan.
     *
     * @return array{viewbox: ?string, center: ?array{lat: float, lon: float}}
     */
    private function resolveLocationBias(Request $request): array
    {
        $viewbox = null;
        $center = null;

        $rawViewbox = $request->query('viewbox');
        if (is_string($rawViewbox) && trim($rawViewbox) !== '') {
            $parts = array_map('trim', explode(',', $rawViewbox));
            if (count($parts) === 4 && $this->allNumeric($parts)) {
                $lon1 = (float) $parts[0];
                $lat1 = (float) $parts[1];
                $lon2 = (float) $parts[2];
                $lat2 = (float) $parts[3];

                if (
                    $lon1 >= -180 && $lon1 <= 180 && $lon2 >= -180 && $lon2 <= 180
                    && $lat1 >= -90 && $lat1 <= 90 && $lat2 >= -90 && $lat2 <= 90
                    && abs($lon1 - $lon2) > 0.0001 && abs($lat1 - $lat2) > 0.0001
                ) {
                    $west = min($lon1, $lon2);
                    $east = max($lon1, $lon2);
                    $south = min($lat1, $lat2);
                    $north = max($lat1, $lat2);

                    $viewbox = sprintf('%.4f,%.4f,%.4f,%.4f', $west, $north, $east, $south);
                    $center = [
                        'lat' => round(($south + $north) / 2, 4),
                        'lon' => round(($west + $east) / 2, 4),
                    ];
                }
            }
        }

        $rawLat = $request->query('lat');
        $rawLng = $request->query('lng', $request->query('lon'));
        if (is_numeric($rawLat) && is_numeric($rawLng)) {
            $lat = (float) $rawLat;
            $lon = (float) $rawLng;
            if ($lat >= -90 && $lat <= 90 && $lon >= -180 && $lon <= 180) {
                $center = [
                    'lat' => round($lat, 4),
                    'lon' => round($lon, 4),
                ];

                if ($viewbox === null) {
                    $delta = 0.15;
                    $west = max(-180.0, $lon - $delta);
                    $east = min(180.0, $lon + $delta);
                    $south = max(-90.0, $lat - $delta);
                    $north = min(90.0, $lat + $delta);
                    $viewbox = sprintf('%.4f,%.4f,%.4f,%.4f', $west, $north, $east, $south);
                }
            }
        }

        return [
            'viewbox' => $viewbox,
            'center' => $center,
        ];
    }

    /**
     * Strategi fallback bertingkat:
     * 1) Nominatim + viewbox (bounded=0) jika bias tersedia
     * 2) Nominatim tanpa viewbox (jika langkah 1 kosong, atau tidak ada bias)
     * 3) Photon (https://photon.komoot.io/api/) dengan bias pusat peta + bbox Indonesia
     *
     * @param  ?array{lat: float, lon: float}  $center
     * @return array<int, array{
     *     title: string,
     *     subtitle: string,
     *     kind: string,
     *     kind_label: string,
     *     display_name: string,
     *     lat: float,
     *     lon: float,
     *     source: string
     * }>
     */
    private function resolveWithFallback(string $query, string $locale, ?string $viewbox, ?array $center): array
    {
        $hadSuccess = false;
        $lastError = null;
        $nominatimFailed = false;

        // 1. Nominatim dengan bias lokasi (viewbox + bounded=0)
        if ($viewbox !== null) {
            try {
                $biased = $this->fetchFromNominatim($query, $locale, $viewbox);
                $hadSuccess = true;
                if ($biased !== []) {
                    return $biased;
                }
            } catch (ConnectionException|RuntimeException $e) {
                $lastError = $e;
                $nominatimFailed = true;
            }
        }

        // 2. Nominatim tanpa bias (hanya bila langkah 1 kosong atau belum dijalankan)
        if (! $nominatimFailed) {
            try {
                $unbiased = $this->fetchFromNominatim($query, $locale, null);
                $hadSuccess = true;
                if ($unbiased !== []) {
                    return $unbiased;
                }
            } catch (ConnectionException|RuntimeException $e) {
                $lastError = $e;
            }
        }

        // 3. Fallback Photon (lebih baik untuk nama tempat/POI & pencarian samar)
        try {
            $photonResults = $this->fetchFromPhoton($query, $locale, $center);
            $hadSuccess = true;
            if ($photonResults !== []) {
                return $photonResults;
            }
        } catch (ConnectionException|RuntimeException $e) {
            $lastError = $e;
        }

        if (! $hadSuccess && $lastError !== null) {
            throw $lastError;
        }

        return [];
    }

    /**
     * Memanggil Nominatim OpenStreetMap dan menormalkan hasil.
     *
     * @return array<int, array{
     *     title: string,
     *     subtitle: string,
     *     kind: string,
     *     kind_label: string,
     *     display_name: string,
     *     lat: float,
     *     lon: float,
     *     source: string
     * }>
     */
    private function fetchFromNominatim(string $query, string $locale, ?string $viewbox): array
    {
        $params = [
            'q' => $query,
            'format' => 'jsonv2',
            'countrycodes' => 'id',
            'limit' => 5,
            'addressdetails' => 1,
            'namedetails' => 1,
        ];

        if ($viewbox !== null) {
            $params['viewbox'] = $viewbox;
            $params['bounded'] = 0;
        }

        $response = Http::withHeaders([
            'User-Agent' => $this->buildUserAgent(),
            'Accept' => 'application/json',
            'Accept-Language' => $locale,
        ])
            ->timeout(8)
            ->get(self::NOMINATIM_ENDPOINT, $params);

        if (! $response->successful()) {
            throw new RuntimeException('Nominatim returned HTTP ' . $response->status());
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new RuntimeException('Invalid Nominatim response payload.');
        }

        $results = [];
        foreach ($payload as $item) {
            if (! is_array($item)) {
                continue;
            }
            if (! isset($item['lat'], $item['lon'], $item['display_name'])) {
                continue;
            }
            if (! is_numeric($item['lat']) || ! is_numeric($item['lon'])) {
                continue;
            }

            $lat = (float) $item['lat'];
            $lon = (float) $item['lon'];
            if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
                continue;
            }

            $displayName = trim((string) $item['display_name']);
            if ($displayName === '') {
                continue;
            }

            $title = $this->extractNominatimTitle($item, $locale, $displayName);
            $subtitle = $this->extractNominatimSubtitle($item, $title, $displayName);
            $kind = $this->classifyKind(
                (string) ($item['category'] ?? $item['class'] ?? ''),
                (string) ($item['type'] ?? ''),
                (string) ($item['addresstype'] ?? '')
            );

            $results[] = [
                'title' => $title,
                'subtitle' => $subtitle,
                'kind' => $kind,
                'kind_label' => __('app.map.kind.' . $kind),
                'display_name' => $displayName,
                'lat' => round($lat, 7),
                'lon' => round($lon, 7),
                'source' => 'nominatim',
            ];

            if (count($results) >= 5) {
                break;
            }
        }

        return $results;
    }

    /**
     * Memanggil Photon (Komoot/OSM) sebagai fallback tanpa API key dan menormalkan ke format seragam.
     *
     * Catatan: Photon hanya mendukung lang=default|en|de|fr (lang=id menghasilkan HTTP 400),
     * sehingga parameter lang hanya dikirim saat locale 'en'; untuk 'id' dipakai default nama lokal OSM.
     *
     * @param  ?array{lat: float, lon: float}  $center
     * @return array<int, array{
     *     title: string,
     *     subtitle: string,
     *     kind: string,
     *     kind_label: string,
     *     display_name: string,
     *     lat: float,
     *     lon: float,
     *     source: string
     * }>
     */
    private function fetchFromPhoton(string $query, string $locale, ?array $center): array
    {
        $params = [
            'q' => $query,
            'limit' => 5,
            'bbox' => self::INDONESIA_BBOX,
        ];

        if ($center !== null) {
            $params['lat'] = $center['lat'];
            $params['lon'] = $center['lon'];
        }

        if ($locale === 'en') {
            $params['lang'] = 'en';
        }

        $response = Http::withHeaders([
            'User-Agent' => $this->buildUserAgent(),
            'Accept' => 'application/json',
        ])
            ->timeout(8)
            ->get(self::PHOTON_ENDPOINT, $params);

        if (! $response->successful()) {
            throw new RuntimeException('Photon returned HTTP ' . $response->status());
        }

        $payload = $response->json();
        if (! is_array($payload) || ! isset($payload['features']) || ! is_array($payload['features'])) {
            throw new RuntimeException('Invalid Photon response payload.');
        }

        $results = [];
        foreach ($payload['features'] as $feature) {
            if (! is_array($feature)) {
                continue;
            }

            $coords = $feature['geometry']['coordinates'] ?? null;
            $props = $feature['properties'] ?? null;
            if (! is_array($coords) || count($coords) < 2 || ! is_array($props)) {
                continue;
            }

            if (! is_numeric($coords[0]) || ! is_numeric($coords[1])) {
                continue;
            }

            // Saring hasil agar tetap di wilayah Indonesia
            $countryCode = strtoupper(trim((string) ($props['countrycode'] ?? '')));
            if ($countryCode !== '' && $countryCode !== 'ID') {
                continue;
            }

            $lon = (float) $coords[0];
            $lat = (float) $coords[1];
            if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
                continue;
            }

            $title = $this->firstNonEmpty([
                $props['name'] ?? null,
                $props['street'] ?? null,
                $props['locality'] ?? null,
                $props['district'] ?? null,
                $props['city'] ?? null,
            ]);

            if ($title === '') {
                continue;
            }

            $subtitleParts = $this->uniqueParts([
                $props['street'] ?? null,
                $props['locality'] ?? null,
                $props['district'] ?? null,
                $props['city'] ?? null,
                $props['county'] ?? null,
                $props['state'] ?? null,
            ], $title);

            $subtitle = implode(', ', array_slice($subtitleParts, 0, 4));
            $displayName = $subtitle !== '' ? $title . ', ' . $subtitle : $title;

            $kind = $this->classifyKind(
                (string) ($props['osm_key'] ?? ''),
                (string) ($props['osm_value'] ?? ''),
                (string) ($props['type'] ?? '')
            );

            $results[] = [
                'title' => $title,
                'subtitle' => $subtitle,
                'kind' => $kind,
                'kind_label' => __('app.map.kind.' . $kind),
                'display_name' => $displayName,
                'lat' => round($lat, 7),
                'lon' => round($lon, 7),
                'source' => 'photon',
            ];

            if (count($results) >= 5) {
                break;
            }
        }

        return $results;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function extractNominatimTitle(array $item, string $locale, string $displayName): string
    {
        $namedetails = is_array($item['namedetails'] ?? null) ? $item['namedetails'] : [];
        $firstSegment = trim(explode(',', $displayName)[0] ?? '');

        return $this->firstNonEmpty([
            $namedetails['name:' . $locale] ?? null,
            $namedetails['name'] ?? null,
            $item['name'] ?? null,
            $firstSegment,
            $displayName,
        ]);
    }

    /**
     * @param  array<string, mixed>  $item
     */
    private function extractNominatimSubtitle(array $item, string $title, string $displayName): string
    {
        $address = is_array($item['address'] ?? null) ? $item['address'] : [];

        if ($address !== []) {
            $candidates = [
                $address['road'] ?? $address['pedestrian'] ?? $address['footway'] ?? null,
                $address['village'] ?? $address['suburb'] ?? $address['neighbourhood'] ?? $address['hamlet'] ?? null,
                $address['city_district'] ?? $address['municipality'] ?? $address['subdistrict'] ?? null,
                $address['city'] ?? $address['town'] ?? $address['county'] ?? null,
                $address['state'] ?? null,
            ];

            $parts = $this->uniqueParts($candidates, $title);
            if ($parts !== []) {
                return implode(', ', array_slice($parts, 0, 4));
            }
        }

        $segments = array_map('trim', explode(',', $displayName));
        array_shift($segments);

        $filtered = [];
        foreach ($segments as $seg) {
            if ($seg === '' || strcasecmp($seg, 'Indonesia') === 0 || preg_match('/^\d{5}$/', $seg) === 1) {
                continue;
            }
            $filtered[] = $seg;
        }

        return implode(', ', array_slice($this->uniqueParts($filtered, $title), 0, 4));
    }

    /**
     * Mengelompokkan kategori/tipe OSM menjadi jenis lokasi yang mudah dibaca pengguna.
     */
    private function classifyKind(string $primary, string $secondary, string $hint): string
    {
        $primary = strtolower(trim($primary));
        $secondary = strtolower(trim($secondary));
        $hint = strtolower(trim($hint));

        if ($primary === 'highway' && ! in_array($secondary, ['bus_stop', 'platform', 'services', 'rest_area'], true)) {
            return 'street';
        }
        if ($hint === 'road' || $hint === 'street') {
            return 'street';
        }

        if (in_array($primary, self::POI_CATEGORIES, true) || $secondary === 'bus_stop') {
            return 'place';
        }

        if (in_array($secondary, self::VILLAGE_TYPES, true) || in_array($hint, self::VILLAGE_TYPES, true)) {
            return 'village';
        }

        if (in_array($secondary, self::DISTRICT_TYPES, true) || in_array($hint, self::DISTRICT_TYPES, true)) {
            return 'district';
        }

        if (in_array($secondary, self::CITY_TYPES, true) || in_array($hint, self::CITY_TYPES, true)) {
            return 'city';
        }

        if ($primary === 'boundary' || $primary === 'place') {
            return 'area';
        }

        return 'place';
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function allNumeric(array $values): bool
    {
        foreach ($values as $value) {
            if (! is_numeric($value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function firstNonEmpty(array $values): string
    {
        foreach ($values as $value) {
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return '';
    }

    /**
     * @param  array<int, mixed>  $values
     * @return array<int, string>
     */
    private function uniqueParts(array $values, string $excludeTitle): array
    {
        $seen = [mb_strtolower(trim($excludeTitle)) => true];
        $result = [];

        foreach ($values as $value) {
            if (! is_string($value)) {
                continue;
            }
            $trimmed = trim($value);
            if ($trimmed === '') {
                continue;
            }
            $key = mb_strtolower($trimmed);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $result[] = $trimmed;
        }

        return $result;
    }

    private function buildUserAgent(): string
    {
        $appUrl = (string) config('app.url', 'http://localhost');

        return 'SetorKu/1.0 (Sistem Informasi Bank Sampah; ' . $appUrl . ')';
    }
}
