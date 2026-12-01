<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Fjp;
use App\Models\Venue;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class NonRegularFjpController extends Controller
{
    private const BRAND_SLUGS = ['kitkat', 'bear-brand', 'milo', 'dancow'];

    private const STATUS_OPTIONS = [
        Fjp::STATUS_PLAN => 'Plan',
        Fjp::STATUS_CONFIRM => 'Confirm',
        Fjp::STATUS_CANCEL => 'Cancel',
        Fjp::STATUS_RESCHEDULE => 'Reschedule',
        Fjp::STATUS_DONE => 'Done',
    ];

    public function searchDataset(Request $request): JsonResponse
    {
        $search = trim($request->string('q')->toString());
        if (mb_strlen($search) < 2) {
            return response()->json(['venues' => []]);
        }

        // Keep the dataset in one editable CSV; local changes are available immediately.
        $dataset = collect(self::readDatasetFile(resource_path('data/supermarket-dataset.csv')));

        $venues = $dataset
            ->filter(fn (array $row) => str_contains(mb_strtolower(implode(' ', [
                $row['Nama Supermarket'] ?? '', $row['Alamat Lengkap'] ?? '', $row['Kota / Kabupaten'] ?? '',
                $row['Kecamatan'] ?? '', $row['Kelurahan / Desa'] ?? '',
            ])), mb_strtolower($search)))
            ->take(10)
            ->map(fn (array $row) => [
                'venue_name' => $row['Nama Supermarket'],
                'address' => $row['Alamat Lengkap'],
                'city' => $row['Kota / Kabupaten'],
                'province' => $row['Provinsi'],
                'kecamatan' => $row['Kecamatan'],
                'kelurahan' => $row['Kelurahan / Desa'],
                'latitude' => $row['Latitude'] ?? '',
                'longitude' => $row['Longitude'] ?? '',
            ])->values();

        return response()->json(['venues' => $venues]);
    }

    /** @return array<int, array<string, string>> */
    private static function parseDatasetCsv(string $csv): array
    {
        $lines = preg_split('/\\r\\n|\\n|\\r/', trim($csv)) ?: [];
        $headers = str_getcsv((string) array_shift($lines));
        $rows = [];
        foreach ($lines as $line) {
            $values = str_getcsv($line);
            if (count($values) < count($headers) || ! ctype_digit((string) ($values[0] ?? ''))) {
                continue;
            }
            $rows[] = array_combine($headers, array_slice($values, 0, count($headers)));
        }

        return $rows;
    }

    /** @return array<int, array<string, string>> */
    private static function readDatasetFile(string $path): array
    {
        return is_file($path) ? self::parseDatasetCsv(file_get_contents($path) ?: '') : [];
    }

    public function index(): Response
    {
        $rows = Fjp::query()
            ->with('brand:id,name')
            ->where('is_non_regular', true)
            ->latest('event_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Fjp $fjp) => [
                'id' => $fjp->id,
                'number' => $fjp->fjp_number ?: (string) $fjp->id,
                'venue_name' => $fjp->event_name,
                'address' => $fjp->address,
                'city' => $fjp->city,
                'kecamatan' => $fjp->kecamatan,
                'kelurahan' => $fjp->kelurahan,
                'brand' => $fjp->brand?->name,
                'brand_id' => $fjp->brand_id,
                'province' => $fjp->province,
                'event_date' => $fjp->event_date?->format('Y-m-d'),
                'start_time' => $fjp->start_time,
                'status' => $fjp->status,
                'status_label' => self::STATUS_OPTIONS[$fjp->status] ?? ucfirst((string) $fjp->status),
                'maps_url' => $fjp->maps_url ?: self::mapsSearchUrl([$fjp->event_name, $fjp->address, $fjp->city, $fjp->province]),
                'google_place_id' => $fjp->google_place_id,
                'latitude' => $fjp->latitude,
                'longitude' => $fjp->longitude,
                'needs' => $fjp->needs,
                'notes' => $fjp->notes,
            ]);

        return Inertia::render('Fjp/NonRegular/Index', [
            'rows' => $rows,
            'brands' => Brand::query()->where('is_active', true)->whereIn('slug', self::BRAND_SLUGS)->orderBy('name')->get(['id', 'name']),
            'mapsApiKey' => config('services.google.maps_key'),
            'canCreate' => request()->user()?->hasPermission('fjp.create') ?? false,
            'canUpdate' => request()->user()?->hasPermission('fjp.update') ?? false,
            'canUpdateStatus' => request()->user()?->hasPermission('fjp.status.update') ?? false,
            'canDelete' => request()->user()?->hasPermission('fjp.delete') ?? false,
            'statusOptions' => collect(self::STATUS_OPTIONS)->map(fn (string $label, string $value) => [
                'value' => $value,
                'label' => $label,
            ])->values(),
        ]);
    }

    public function searchVenues(Request $request): JsonResponse
    {
        $search = trim($request->string('q')->toString());
        if (mb_strlen($search) < 3) {
            return response()->json(['venues' => []]);
        }

        $pattern = '%'.$search.'%';
        $savedVenues = Venue::query()
            ->where('name', 'like', $pattern)
            ->orderBy('name')
            ->limit(8)
            ->get(['name', 'address', 'city', 'province', 'latitude', 'longitude'])
            ->map(fn (Venue $venue) => [
                'venue_name' => $venue->name,
                'address' => $venue->address ?? '',
                'city' => $venue->city ?? '',
                'province' => $venue->province ?? '',
                'latitude' => (string) ($venue->latitude ?? ''),
                'longitude' => (string) ($venue->longitude ?? ''),
                'google_place_id' => '',
                'maps_url' => ($venue->latitude && $venue->longitude)
                    ? 'https://www.google.com/maps?q='.$venue->latitude.','.$venue->longitude
                    : (self::mapsSearchUrl([$venue->name, $venue->address, $venue->city, $venue->province]) ?? ''),
                'source' => 'saved',
            ]);

        $savedFjps = Fjp::query()
            ->where('is_non_regular', true)
            ->where('event_name', 'like', $pattern)
            ->orderByDesc('id')
            ->limit(8)
            ->get(['event_name', 'address', 'city', 'province', 'latitude', 'longitude', 'google_place_id', 'maps_url'])
            ->map(fn (Fjp $fjp) => [
                'venue_name' => $fjp->event_name,
                'address' => $fjp->address ?? '',
                'city' => $fjp->city ?? '',
                'province' => $fjp->province ?? '',
                'latitude' => (string) ($fjp->latitude ?? ''),
                'longitude' => (string) ($fjp->longitude ?? ''),
                'google_place_id' => $fjp->google_place_id ?? '',
                'maps_url' => $fjp->maps_url ?: (self::mapsSearchUrl([$fjp->event_name, $fjp->address, $fjp->city, $fjp->province]) ?? ''),
                'source' => 'saved',
            ]);

        $mapCacheKey = 'fjp-non-regular:map:'.md5(mb_strtolower($search));
        $cachedMapVenues = Cache::get($mapCacheKey);
        if (! is_array($cachedMapVenues)) {
            $cachedMapVenues = (function () use ($search): array {
                $queries = [$search];
                $broadened = trim(preg_replace('/\b(swalayan|supermarket|mall|plaza|toko)\b/i', '', $search) ?? '');
                if ($broadened !== '' && mb_strtolower($broadened) !== mb_strtolower($search)) {
                    $queries[] = $broadened;
                }

                $features = [];
                foreach ($queries as $query) {
                    try {
                        $found = Http::acceptJson()
                            ->withUserAgent(config('app.name', 'Laravel').' venue search')
                            ->connectTimeout(2)
                            ->timeout(5)
                            ->get('https://photon.komoot.io/api/', [
                                'q' => $query,
                                'limit' => 5,
                                'lang' => 'en',
                                'countrycode' => 'id',
                            ])
                            ->throw()
                            ->json('features', []);
                        $features = array_merge($features, is_array($found) ? $found : []);
                    } catch (\Throwable) {
                        // Try the next spelling/provider query.
                    }

                    if ($features !== []) {
                        break;
                    }
                }

                $mapped = collect($features)->map(function (array $feature): array {
                    $properties = $feature['properties'] ?? [];
                    $coordinates = $feature['geometry']['coordinates'] ?? [];
                    $name = trim((string) ($properties['name'] ?? ''));
                    $city = (string) ($properties['city'] ?? $properties['district'] ?? $properties['county'] ?? '');
                    $province = (string) ($properties['state'] ?? '');
                    $addressParts = array_filter([
                        $name,
                        trim(implode(' ', array_filter([
                            (string) ($properties['housenumber'] ?? ''),
                            (string) ($properties['street'] ?? ''),
                        ]))),
                        (string) ($properties['district'] ?? ''),
                        $city,
                        $province,
                        (string) ($properties['country'] ?? ''),
                    ], fn (string $part): bool => trim($part) !== '');
                    $address = implode(', ', array_values(array_unique($addressParts)));
                    $latitude = isset($coordinates[1]) ? (string) $coordinates[1] : '';
                    $longitude = isset($coordinates[0]) ? (string) $coordinates[0] : '';
                    $venue = [
                        'venue_name' => $name,
                        'address' => $address,
                        'city' => $city,
                        'province' => $province,
                        'google_place_id' => '',
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'maps_url' => '',
                        'source' => 'map',
                    ];
                    $venue['maps_url'] = self::mapsSearchUrl([$name, $address]) ?? '';

                    return $venue;
                })->filter(fn (array $venue): bool => $venue['venue_name'] !== '')->all();

                // Nominatim often resolves a venue when the full query includes
                // a generic shop word that is absent from the map entry name.
                if ($broadened !== '') {
                    try {
                        $results = Http::acceptJson()
                            ->withUserAgent(config('app.name', 'Laravel').' venue search (contact administrator)')
                            ->connectTimeout(2)
                            ->timeout(5)
                            ->get('https://nominatim.openstreetmap.org/search', [
                                'q' => $broadened,
                                'format' => 'jsonv2',
                                'addressdetails' => 1,
                                'limit' => 5,
                                'countrycodes' => 'id',
                            ])
                            ->throw()
                            ->json();

                        $nominatim = collect(is_array($results) ? $results : [])->map(function (array $result): array {
                            $address = $result['address'] ?? [];
                            $city = (string) ($address['city'] ?? $address['town'] ?? $address['municipality'] ?? $address['village'] ?? '');
                            $province = (string) ($address['state'] ?? '');
                            $name = trim((string) ($result['name'] ?? ''));
                            $fullAddress = trim((string) ($result['display_name'] ?? ''));
                            $name = $name !== '' ? $name : (string) (array_key_first($address) ? ($address[array_key_first($address)] ?? '') : '');
                            $latitude = (string) ($result['lat'] ?? '');
                            $longitude = (string) ($result['lon'] ?? '');

                            return [
                                'venue_name' => $name,
                                'address' => $fullAddress,
                                'city' => $city,
                                'province' => $province,
                                'google_place_id' => '',
                                'latitude' => $latitude,
                                'longitude' => $longitude,
                                'maps_url' => self::mapsSearchUrl([$name, $fullAddress]) ?? '',
                                'source' => 'map',
                            ];
                        })->filter(fn (array $venue): bool => $venue['venue_name'] !== '')->all();

                        $mapped = array_merge($nominatim, $mapped);
                    } catch (\Throwable) {
                        // Keep Photon matches when Nominatim is unavailable.
                    }
                }

                return $mapped;
            })();

            // Do not cache outages or empty responses; the next keystroke can
            // retry immediately when a map provider is temporarily unavailable.
            if ($cachedMapVenues !== []) {
                Cache::put($mapCacheKey, $cachedMapVenues, now()->addHours(6));
            }
        }
        $mapVenues = collect($cachedMapVenues);

        // Prefer current map data over previously entered rows, which may have
        // incomplete or incorrect address details.
        $venues = $mapVenues->concat($savedVenues)->concat($savedFjps)
            ->unique(fn (array $venue) => mb_strtolower($venue['venue_name'].'|'.$venue['address']))
            ->take(8)
            ->values();

        return response()->json(['venues' => $venues]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')->where('is_active', true)],
            'venue_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
            'kecamatan' => ['nullable', 'string', 'max:120'],
            'kelurahan' => ['nullable', 'string', 'max:120'],
            'event_date' => ['nullable', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'maps_url' => ['nullable', 'url', 'max:2000'],
            'needs' => ['nullable', 'string', 'max:5000'],
            'google_place_id' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        abort_unless(Brand::query()->whereKey($data['brand_id'])->whereIn('slug', self::BRAND_SLUGS)->exists(), 422, 'Brand tidak tersedia untuk FJP Non Reguler.');

        Fjp::create([
            'fjp_number' => Fjp::generateNumber(),
            'event_name' => $data['venue_name'],
            'brand_id' => $data['brand_id'],
            'address' => $data['address'],
            'city' => $data['city'] ?? null,
            'province' => $data['province'] ?? null,
            'kecamatan' => $data['kecamatan'] ?? null,
            'kelurahan' => $data['kelurahan'] ?? null,
            'event_date' => $data['event_date'] ?? null,
            'start_time' => $data['start_time'] ?? null,
            'maps_url' => $data['maps_url'] ?: self::mapsSearchUrl([$data['venue_name'], $data['address'], $data['city'] ?? null, $data['province'] ?? null]),
            'google_place_id' => $data['google_place_id'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'needs' => $data['needs'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => Fjp::STATUS_PLAN,
            'is_non_regular' => true,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'FJP Non Reguler berhasil ditambahkan.');
    }

    public function update(Request $request, Fjp $fjp): RedirectResponse
    {
        abort_unless($fjp->is_non_regular, 404);

        $data = $request->validate([
            'brand_id' => ['required', 'integer', Rule::exists('brands', 'id')->where('is_active', true)],
            'venue_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
            'kecamatan' => ['nullable', 'string', 'max:120'],
            'kelurahan' => ['nullable', 'string', 'max:120'],
            'event_date' => ['nullable', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'maps_url' => ['nullable', 'url', 'max:2000'],
            'needs' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'google_place_id' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        abort_unless(Brand::query()->whereKey($data['brand_id'])->whereIn('slug', self::BRAND_SLUGS)->exists(), 422, 'Brand tidak tersedia untuk FJP Non Reguler.');

        $old = $fjp->only(['event_name', 'brand_id', 'address', 'city', 'province', 'kecamatan', 'kelurahan', 'event_date', 'start_time', 'maps_url', 'needs', 'notes']);
        $fjp->update([
            'event_name' => $data['venue_name'],
            'brand_id' => $data['brand_id'],
            'address' => $data['address'],
            'city' => $data['city'] ?? null,
            'province' => $data['province'] ?? null,
            'kecamatan' => $data['kecamatan'] ?? null,
            'kelurahan' => $data['kelurahan'] ?? null,
            'event_date' => $data['event_date'] ?? null,
            'start_time' => $data['start_time'] ?? null,
            'maps_url' => $data['maps_url'] ?: self::mapsSearchUrl([$data['venue_name'], $data['address'], $data['city'] ?? null, $data['province'] ?? null]),
            'google_place_id' => $data['google_place_id'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'needs' => $data['needs'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        AuditLogger::log('UPDATE_NON_REGULAR_FJP', 'fjp', $fjp, $old, $data);

        return back()->with('success', 'FJP Non Reguler berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Fjp $fjp): RedirectResponse
    {
        abort_unless($fjp->is_non_regular, 404);

        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(self::STATUS_OPTIONS))],
        ]);

        DB::transaction(function () use ($fjp, $data): void {
            $locked = Fjp::query()->lockForUpdate()->findOrFail($fjp->id);
            $oldStatus = (string) $locked->status;
            if ($oldStatus === $data['status']) {
                return;
            }

            $locked->update(['status' => $data['status']]);
            AuditLogger::log('UPDATE_NON_REGULAR_FJP_STATUS', 'fjp', $locked, ['status' => $oldStatus], ['status' => $data['status']]);
        });

        return back()->with('success', 'Status FJP Non Reguler diperbarui.');
    }

    public function destroy(Fjp $fjp): RedirectResponse
    {
        abort_unless($fjp->is_non_regular, 404);
        $fjp->delete();

        return back()->with('success', 'FJP Non Reguler dihapus.');
    }

    /** @param  array<int, string|null>  $parts */
    private static function mapsSearchUrl(array $parts): ?string
    {
        $query = implode(', ', array_filter(array_map('trim', $parts), fn (string $part) => $part !== ''));

        return $query === '' ? null : 'https://www.google.com/maps/search/?api=1&query='.urlencode($query);
    }
}
