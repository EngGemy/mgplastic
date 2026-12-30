<?php

namespace App\Services;

use App\Models\HomeMapCity;
use App\Models\Product;
use App\Models\WebsiteSetting;
use App\Support\HomeContentDefaults;
use App\Support\HomeImage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Builds everything the redesigned home page needs: admin-edited content
 * layered over the design defaults, showroom products, map cities and the
 * JSON config consumed by public/js/home.js.
 */
class HomePageService
{
    public const CACHE_KEY = 'home.page.raw.v1';

    public const CACHE_VER_KEY = 'home.page.ver';

    /** Render from design defaults only (fallback when live data cannot be rendered). */
    private bool $defaultsOnly = false;

    public function useDefaultsOnly(): static
    {
        $copy = clone $this;
        $copy->defaultsOnly = true;

        return $copy;
    }

    public const CACHE_TTL = 3600;

    public static function forget(): void
    {
        try {
            $current = (int) Cache::get(self::CACHE_VER_KEY, 1);
            $next = $current + 1;
            Cache::forever(self::CACHE_VER_KEY, $next);
            Cache::forget(self::CACHE_KEY);
            Cache::forget(self::CACHE_KEY.'.'.$current);
        } catch (\Throwable) {
            // Cache backend unavailable (e.g. Redis down): next request rebuilds anyway.
        }

        \App\Support\PublicPageCache::purgePublicPages();
    }

    /** @return array<string, mixed> */
    public function viewData(): array
    {
        $raw = $this->raw();
        $c = $raw['content'];

        $logo = HomeImage::url($c['brand']['logo']);
        $whatsapp = $this->whatsappDigits($c['contact']['whatsapp_number']);

        $directory = app(DistributorDirectoryService::class);
        $distributors = $this->defaultsOnly
            ? []
            : $directory->all($c['distributors']['wa_text'] ?? null);

        return [
            'c' => $c,
            'logoUrl' => $logo,
            'whatsapp' => $whatsapp,
            'portalUrl' => route('portal'),
            'loginUrls' => $this->loginUrls(),
            'loginItems' => $this->loginItems($c['login']['items']),
            'distributors' => $distributors,
            'distributorCities' => $directory->cities($distributors),
            'cities' => $raw['cities'],
            'products' => collect($raw['products'])
                ->map(fn (array $p) => $p + ['url' => HomeImage::url($p['image'])])
                ->filter(fn (array $p) => $p['url'])
                ->values()
                ->all(),
            'config' => $this->jsConfig($raw, $whatsapp),
        ];
    }

    /**
     * Cached, URL-independent payload (raw image paths only).
     *
     * @return array{content: array<string, mixed>, products: list<array<string, mixed>>, cities: list<array<string, mixed>>}
     */
    public function raw(): array
    {
        if ($this->defaultsOnly) {
            return [
                'content' => HomeContentDefaults::content(),
                'products' => HomeContentDefaults::products(),
                'cities' => HomeContentDefaults::cities(),
            ];
        }

        $build = fn () => [
            'content' => $this->content(),
            'products' => $this->products(),
            'cities' => $this->cities(),
        ];

        try {
            $ver = (int) Cache::get(self::CACHE_VER_KEY, 1);

            return Cache::remember(self::CACHE_KEY.'.'.$ver, self::CACHE_TTL, $build);
        } catch (\Throwable) {
            return $build();
        }
    }

    /**
     * Default destination per account kind (an admin-entered URL always wins).
     *
     * @return array<string, string>
     */
    public function loginUrls(): array
    {
        return [
            'distributor' => url('/distributor'),
            'trader' => url('/trader'),
            'plumber' => (string) (config('portal.plumber_app_url') ?: '#app'),
            'custom' => route('portal'),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public function loginItems(array $items): array
    {
        $defaults = $this->loginUrls();

        return collect($this->withoutAdminItems($items))
            ->map(function (array $item) use ($defaults): array {
                $href = trim((string) ($item['url'] ?? ''));
                $item['href'] = $href !== '' ? $href : ($defaults[$item['kind'] ?? 'custom'] ?? $defaults['custom']);
                $item['external'] = (bool) preg_match('#^https?://#i', $item['href'])
                    && ! str_starts_with($item['href'], url('/'));

                return $item;
            })
            ->values()
            ->all();
    }

    /**
     * The public site never links to the admin panel: drop "admin" cards even if
     * an older saved design still contains one.
     *
     * @param  array<int|string, mixed>  $items
     * @return list<mixed>
     */
    protected function withoutAdminItems(array $items): array
    {
        return array_values(array_filter(
            $items,
            fn ($item) => ($item['kind'] ?? null) !== 'admin',
        ));
    }

    /** @return array<string, mixed> */
    public function content(): array
    {
        $stored = [];

        try {
            $stored = (array) (WebsiteSetting::instance()->home_content ?? []);
        } catch (\Throwable) {
            // Table not migrated yet — fall back to the design defaults.
        }

        $content = $this->merge(HomeContentDefaults::content(), $stored);

        $items = $this->withoutAdminItems((array) $content['login']['items']);
        $content['login']['items'] = $items !== [] ? $items : HomeContentDefaults::content()['login']['items'];

        return $content;
    }

    /**
     * Stored values win; blank scalars and empty lists fall back to defaults.
     *
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $stored
     * @return array<string, mixed>
     */
    public function merge(array $defaults, array $stored): array
    {
        $out = [];

        foreach ($defaults as $key => $default) {
            $value = $stored[$key] ?? null;

            if (is_array($default)) {
                if (array_is_list($default)) {
                    $out[$key] = is_array($value) && $value !== [] ? array_values($value) : $default;
                } else {
                    $out[$key] = $this->merge($default, is_array($value) ? $value : []);
                }

                continue;
            }

            $out[$key] = ($value === null || $value === '') ? $default : $value;
        }

        return $out;
    }

    /** @return list<array{image:string,name:string,system:string,type:string,pipe:bool}> */
    public function products(): array
    {
        $flagged = $this->flaggedProducts();
        if ($flagged !== []) {
            return $flagged;
        }

        $wall = $this->wallProducts();

        return $wall !== [] ? $wall : HomeContentDefaults::products();
    }

    /** @return list<array{image:string,name:string,system:string,type:string,pipe:bool}> */
    protected function flaggedProducts(): array
    {
        try {
            return Product::query()
                ->with(['translations', 'category.translations', 'standard'])
                ->where('show_on_home', true)
                ->orderBy('home_sort')
                ->orderBy('id')
                ->limit(40)
                ->get()
                ->map(function (Product $p): ?array {
                    $image = $p->home_image ?: $p->primaryImagePath();
                    if (! filled($image)) {
                        return null;
                    }

                    return [
                        'image' => $image,
                        'name' => (string) (optional($p->translate('ar'))->name ?: optional($p->translate('en'))->name ?: 'منتج'),
                        'system' => $this->systemOf($p),
                        'type' => (string) ($p->category?->name ?? ''),
                        'pipe' => (bool) $p->home_is_pipe,
                    ];
                })
                ->filter()
                ->values()
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return list<array{image:string,name:string,system:string,type:string,pipe:bool}> */
    protected function wallProducts(): array
    {
        $rows = $this->content()['products']['wall'] ?? [];
        if (! is_array($rows)) {
            return [];
        }

        return collect($rows)
            ->map(function ($row): ?array {
                if (! is_array($row) || ! filled($row['image'] ?? null)) {
                    return null;
                }

                $system = in_array($row['system'] ?? null, ['eu', 'us'], true) ? $row['system'] : 'eu';

                return [
                    'image' => (string) $row['image'],
                    'name' => (string) ($row['name'] ?? 'منتج'),
                    'system' => $system,
                    'type' => (string) ($row['type'] ?? ''),
                    'pipe' => (bool) ($row['pipe'] ?? false),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    protected function systemOf(Product $p): string
    {
        $system = strtolower((string) $p->system);
        if (in_array($system, ['eu', 'us'], true)) {
            return $system;
        }

        return match ((string) $p->standard?->code) {
            '114' => 'us',
            default => 'eu',
        };
    }

    /** @return list<array<string, mixed>> */
    public function cities(): array
    {
        $rows = [];

        if (Schema::hasTable('home_map_cities')) {
            $rows = HomeMapCity::query()->active()->ordered()->get()->map->toArray()->all();
        }

        if ($rows === []) {
            $rows = HomeContentDefaults::cities();
        }

        return array_values($rows);
    }

    public function whatsappDigits(?string $value): string
    {
        $digits = preg_replace('/\D+/', '', (string) $value) ?? '';

        if ($digits === '') {
            return '218947007555';
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '218'.substr($digits, 1);
        }

        return $digits;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    protected function jsConfig(array $raw, string $whatsapp): array
    {
        $c = $raw['content'];
        $p = $c['products'];

        $products = collect($raw['products'])
            ->map(fn (array $row) => [
                'i' => HomeImage::url($row['image']),
                'n' => $row['name'],
                's' => $row['system'],
                't' => $row['type'],
                'pipe' => $row['pipe'] ? 1 : 0,
            ])
            ->filter(fn (array $row) => $row['i'])
            ->values()
            ->all();

        $systems = [];
        foreach (['eu' => 'var(--eu)', 'us' => 'var(--us)'] as $key => $color) {
            $s = $p['systems'][$key];
            $systems[$key] = [
                'n' => $s['name'],
                'c' => $color,
                'fit' => $s['fit'],
                'pipe' => $s['pipe'],
                'd' => $s['diameter'],
                'm' => $s['material'],
            ];
        }

        return [
            'wa' => $whatsapp,
            'products' => $products,
            'systems' => $systems,
            'orbit' => collect($c['hero']['orbit'])
                ->map(fn ($row) => HomeImage::url($row['image'] ?? null))
                ->filter()
                ->values()
                ->all(),
            'cities' => collect($raw['cities'])->map(fn (array $city) => array_filter([
                'n' => $city['name'],
                'lo' => (float) $city['lng'],
                'la' => (float) $city['lat'],
                'hub' => ! empty($city['is_hub']) ? 1 : null,
                'sm' => ! empty($city['is_small']) ? 1 : null,
                'k' => $city['kind'] ?? '',
                't' => $city['text'] ?? null,
                'a' => $city['anchor'] ?? null,
                'dx' => $city['dx'] ?? null,
                'dy' => $city['dy'] ?? null,
            ], fn ($v) => $v !== null && $v !== ''))->values()->all(),
            'text' => [
                'metaFit' => $p['meta_fit'],
                'metaPipe' => $p['meta_pipe'],
                'metaDiameter' => $p['meta_diameter'],
                'metaMaterial' => $p['meta_material'],
                'sheet' => $p['sheet'],
                'mapDefault' => $c['map']['city_default_text'],
                'mapWa' => $c['map']['wa_text'],
                'otherCity' => $c['contact']['form']['other_city'],
                'formGreeting' => $c['contact']['form']['wa_greeting'],
            ],
            'wallet' => [
                'balance' => (float) $c['app']['wallet']['balance'],
                'rate' => (float) $c['app']['wallet']['rate'],
            ],
        ];
    }
}
