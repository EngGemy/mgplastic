<?php

namespace App\Models;

use App\Support\PublicStorageUrl;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory, Translatable;

    public $translatedAttributes = ['name', 'description', 'usage'];

    /** Skip duplicate audit when ProductPointsRateService already logged the change. */
    public bool $pointsRateAudited = false;

    /** Captured in observer before save when points_per_unit changes. */
    public ?float $pointsRateOldValue = null;

    protected $fillable = [
        'product_category_id',
        'product_standard_id',
        'product_color_id',
        'length_m',
        'thickness_mm',
        'volume_ml',
        'classification',
        'pieces_per_box',
        'piece_price_lyd',
        'piece_price_aed',
        'box_price_lyd',
        'box_price_aed',
        'notes',
        'main_image',
        'image_thumb',
        'meta',

        // ✅ الحقول الجديدة
        'catalog_image_path',
        'catalog_image_mime',
        'catalog_image_size',
        'catalog_pdf_path',
        'catalog_pdf_mime',
        'catalog_pdf_size',
        'points_per_unit',
        'point_value_type',
        'point_value_percent',
        'point_value_fixed',
        'reference_unit_price_cents',
        'catalog_family',
        'angle',
        'size_value',
        'size_unit',
        'size2_value',
        'system',
        'variant',
        'derived_at',
        'show_on_home',
        'home_sort',
        'home_image',
        'home_is_pipe',
    ];

    protected $casts = [
        'show_on_home' => 'boolean',
        'home_is_pipe' => 'boolean',
        'home_sort' => 'integer',
        'length_m' => 'float',
        'thickness_mm' => 'float',
        'volume_ml' => 'float',
        'pieces_per_box' => 'integer',
        'piece_price_lyd' => 'decimal:3',
        'piece_price_aed' => 'decimal:3',
        'box_price_lyd' => 'decimal:3',
        'box_price_aed' => 'decimal:3',
        'meta' => 'array',
        'points_per_unit' => 'decimal:4',
        'point_value_percent' => 'decimal:4',
        'point_value_fixed' => 'decimal:4',
        'reference_unit_price_cents' => 'integer',
        'angle' => 'float',
        'size_value' => 'float',
        'size2_value' => 'float',
        'variant' => 'array',
        'derived_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(function (Product $product): void {
            $imageChanged = $product->wasChanged(['catalog_image_path', 'main_image', 'home_image'])
                || $product->wasRecentlyCreated;

            if (filled($product->home_image) && ($product->wasChanged('home_image') || $product->wasRecentlyCreated)) {
                try {
                    $optimized = app(\App\Services\ImageThumbnailService::class)
                        ->optimizeHomeImage((string) $product->home_image);
                    if (filled($optimized) && $optimized !== $product->home_image) {
                        $product->forceFill(['home_image' => $optimized])->saveQuietly();
                    }
                } catch (\Throwable) {
                    // Homepage cut-out stays as uploaded if conversion fails.
                }
            }

            if ($imageChanged && ($product->wasChanged(['catalog_image_path', 'main_image']) || $product->wasRecentlyCreated)) {
                $source = $product->primaryImagePath();
                if ($source !== null) {
                    app(\App\Services\ImageOptimizer::class)->optimizeQuietly($source);

                    try {
                        $thumb = app(\App\Services\ImageThumbnailService::class)
                            ->makeProductThumb($source, 320);
                        if ($thumb && $thumb !== $product->image_thumb) {
                            $product->forceFill(['image_thumb' => $thumb])->saveQuietly();
                        }
                    } catch (\Throwable) {
                        // Thumbnail generation is best-effort; full image still serves.
                    }
                }
            }

            // Bust after optimize so the public page never caches a deleted PNG path.
            if ($product->show_on_home || $product->wasChanged(['show_on_home', 'home_image', 'main_image', 'catalog_image_path']) || $imageChanged) {
                \App\Services\HomePageService::forget();
            }
        });

        static::deleted(function (Product $product): void {
            if ($product->show_on_home) {
                \App\Services\HomePageService::forget();
            }
        });
    }

    // --- Relations ---
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function standard(): BelongsTo
    {
        return $this->belongsTo(ProductStandard::class, 'product_standard_id');
    }

    public function color(): BelongsTo
    {
        return $this->belongsTo(ProductColor::class, 'product_color_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(ProductTag::class, 'product_tag');
    }

    /**
     * Snapshot copied onto a price-list line. These prices stay off the public catalog.
     *
     * @return array{product_id: int, item_name: string, pieces_per_box: ?int, piece_price_lyd: float|string, piece_price_aed: float|string, box_price_lyd: float|string, box_price_aed: float|string}
     */
    public function quoteLinePayload(): array
    {
        return [
            'product_id' => $this->id,
            'item_name' => localized_name($this, 'name', 'منتج #'.$this->id),
            'pieces_per_box' => $this->pieces_per_box,
            'piece_price_lyd' => $this->piece_price_lyd ?? 0,
            'piece_price_aed' => $this->piece_price_aed ?? 0,
            'box_price_lyd' => $this->box_price_lyd ?? 0,
            'box_price_aed' => $this->box_price_aed ?? 0,
        ];
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function pointsRateChanges(): HasMany
    {
        return $this->hasMany(ProductPointsRateChange::class)->latest();
    }

    public function latestPointsRateChange(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(ProductPointsRateChange::class)->latestOfMany();
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function productSizes(): HasMany
    {
        return $this->hasMany(ProductSize::class);
    }

    // ✅ Many-to-many sizes relation
    public function sizes(): BelongsToMany
    {
        return $this->belongsToMany(Size::class, 'product_sizes')->withTimestamps();
    }

    public function sizesUs(): BelongsToMany
    {
        return $this->sizes()->whereHas('system', fn ($q) => $q->where('code', 'us'));
    }

    public function sizesEu(): BelongsToMany
    {
        return $this->sizes()->whereHas('system', fn ($q) => $q->where('code', 'eu'));
    }

    // --- Scopes ---

    public function scopeVisibleInApp(Builder $query): Builder
    {
        return $query->where(function (Builder $inner) {
            $inner->whereNull('product_category_id')
                ->orWhereHas('category', fn (Builder $category) => $category->visibleForApp());
        });
    }

    /**
     * Safe product search across translations + real columns.
     * Avoids Filament/API errors from querying a non-existent products.name column.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $variants = self::searchTermVariants($term);

        return $query->where(function (Builder $q) use ($variants, $term) {
            foreach ($variants as $variant) {
                $like = '%'.$variant.'%';
                $q->orWhere(function (Builder $inner) use ($like, $variant) {
                    $inner->whereHas('translations', function (Builder $t) use ($like) {
                        $t->where('name', 'like', $like)
                            ->orWhere('description', 'like', $like)
                            ->orWhere('usage', 'like', $like);
                    })
                        ->orWhereHas('category.translations', fn (Builder $t) => $t->where('name', 'like', $like))
                        ->orWhereHas('category.parent.translations', fn (Builder $t) => $t->where('name', 'like', $like))
                        ->orWhere('classification', 'like', $like)
                        ->orWhere('notes', 'like', $like)
                        ->orWhereHas('tags', fn (Builder $t) => $t->where('name', 'like', $like))
                        ->orWhereHas('sizes', function (Builder $s) use ($like) {
                            $s->where('code', 'like', $like)
                                ->orWhere('label_ar', 'like', $like)
                                ->orWhere('label_en', 'like', $like);
                        })
                        ->orWhereHas('variants', fn (Builder $v) => $v->where('catalog_code', 'like', $like))
                        ->orWhere('id', is_numeric($variant) ? (int) $variant : 0);
                });
            }

            // Keep exact original term match even if not in variants (safety).
            if (! in_array($term, $variants, true)) {
                $like = '%'.$term.'%';
                $q->orWhereHas('translations', fn (Builder $t) => $t->where('name', 'like', $like));
            }
        });
    }

    /**
     * Arabic-tolerant search variants (همزة / تاء مربوطة) + lowercase latin.
     *
     * @return list<string>
     */
    public static function searchTermVariants(string $term): array
    {
        $term = trim($term);
        if ($term === '') {
            return [];
        }

        $normalized = self::normalizeArabicSearch($term);
        $variants = [
            $term,
            mb_strtolower($term),
            $normalized,
            mb_strtolower($normalized),
            str_replace('ه', 'ة', $normalized),
            str_replace('ة', 'ه', $term),
            str_replace('ا', 'أ', $normalized),
            str_replace('ا', 'إ', $normalized),
            str_replace('ا', 'آ', $normalized),
            str_replace(['أ', 'إ', 'آ'], 'ا', $term),
        ];

        return array_values(array_unique(array_filter($variants)));
    }

    public static function normalizeArabicSearch(string $value): string
    {
        $value = trim($value);
        $map = [
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
            'ى' => 'ي', 'ئ' => 'ي', 'ؤ' => 'و',
            'ة' => 'ه',
            'ً' => '', 'ٌ' => '', 'ٍ' => '', 'َ' => '', 'ُ' => '', 'ِ' => '', 'ّ' => '', 'ْ' => '',
        ];

        return strtr($value, $map);
    }

    // --- Accessors & Helpers ---

    /** الحجم باللتر من الملي */
    public function getVolumeLitersAttribute(): ?float
    {
        return $this->volume_ml !== null ? round($this->volume_ml / 1000, 3) : null;
    }

    /** هل التصنيف Accessories/ملحقات؟ */
    public function isAccessories(): bool
    {
        $cat = $this->category;
        if (! $cat) {
            return false;
        }

        // Avoid N+1: only load when callers forgot to eager-load category/parent.
        if (! $this->relationLoaded('category')
            || ($cat->parent_id && ! $cat->relationLoaded('parent'))) {
            $cat->loadMissing('parent.translations', 'translations');
        }

        return $cat->isAccessoriesFamily();
    }

    /** MG network product that awards loyalty points. */
    public function awardsPoints(): bool
    {
        return (float) ($this->points_per_unit ?? 0) > 0;
    }

    /**
     * Catalog classification for mobile/POS:
     * - mg_points: MG product with points
     * - mg_no_points: MG catalog item sold without points (still orderable)
     */
    public function productKind(): string
    {
        return $this->awardsPoints() ? 'mg_points' : 'mg_no_points';
    }

    /** Effective PPU for orders/POS — never negative. */
    public function effectivePointsPerUnit(): float
    {
        return max(0, (float) ($this->points_per_unit ?? 0));
    }

    /** إجمالي القيمة المالية لنقاط وحدة واحدة (د.ل) */
    public function pointMonetaryValuePerUnit(?int $unitPriceCents = null): float
    {
        $priceCents = $unitPriceCents ?? $this->reference_unit_price_cents ?? 0;
        $points = (float) $this->points_per_unit;

        if ($this->point_value_type === 'percent' && $this->point_value_percent && $priceCents > 0) {
            return round(($priceCents / 100) * ((float) $this->point_value_percent / 100), 4);
        }

        if ($this->point_value_type === 'fixed' && $this->point_value_fixed && $points > 0) {
            return round($points * (float) $this->point_value_fixed, 4);
        }

        return 0.0;
    }

    /** قيمة النقطة الواحدة (د.ل) */
    public function pointMonetaryValuePerPoint(?int $unitPriceCents = null): float
    {
        $points = (float) $this->points_per_unit;
        if ($points <= 0) {
            return 0.0;
        }

        return round($this->pointMonetaryValuePerUnit($unitPriceCents) / $points, 4);
    }

    public function pointValueTypeLabel(): string
    {
        return match ($this->point_value_type) {
            'percent' => 'نسبة',
            'fixed' => 'ثابت',
            default => '—',
        };
    }

    public function pointConversionSummary(): string
    {
        if ($this->point_value_type === 'percent') {
            $price = $this->reference_unit_price_cents
                ? number_format($this->reference_unit_price_cents / 100, 2).' د.ل'
                : '—';

            return number_format((float) $this->point_value_percent, 2).'% من '.$price;
        }

        if ($this->point_value_type === 'fixed') {
            return number_format((float) $this->point_value_fixed, 4).' د.ل / نقطة';
        }

        return '—';
    }

    /**
     * ✅ إجبار إرجاع قيمة الـ path بشكل صحيح حتى لو اتخزنت array/URL
     * هذي Accessors على نفس الأعمدة
     */
    public function getCatalogImagePathAttribute($value): ?string
    {
        return $this->normalizePathStringOrArray($value);
    }

    public function getCatalogPdfPathAttribute($value): ?string
    {
        return $this->normalizePathStringOrArray($value);
    }

    /** ✅ URLs جاهزة */
    public function getCatalogImageUrlAttribute(): ?string
    {
        return $this->resolveExistingPublicUrl($this->catalog_image_path);
    }

    public function getDisplayImageUrlAttribute(): ?string
    {
        foreach ([$this->main_image, $this->catalog_image_path] as $raw) {
            $url = $this->resolveExistingPublicUrl($raw);
            if ($url) {
                return $url;
            }
        }

        return null;
    }

    /**
     * Gallery payload for APIs. The main product image is always first so
     * media consumers see the same photo as the product card.
     *
     * @return list<array{id: int|null, path: string|null, url: string|null, sort: int}>
     */
    public function galleryApiItems(): array
    {
        $items = [];
        $images = $this->relationLoaded('images')
            ? $this->images
            : $this->images()->orderBy('sort')->get();

        foreach ($images->sortBy('sort')->values() as $img) {
            $path = $this->normalizePathStringOrArray($img->image ?? $img->path ?? null);
            if (! $path) {
                continue;
            }

            $items[] = [
                'id' => (int) $img->id,
                'path' => $path,
                'url' => $this->resolveExistingPublicUrl($path) ?? PublicStorageUrl::try($path),
                'sort' => (int) ($img->sort ?? 0),
            ];
        }

        $mainPath = $this->normalizePathStringOrArray($this->main_image);
        if ($mainPath) {
            $already = collect($items)->contains(
                fn (array $row) => ($row['path'] ?? null) === $mainPath
            );
            if (! $already) {
                array_unshift($items, [
                    'id' => null,
                    'path' => $mainPath,
                    'url' => $this->resolveExistingPublicUrl($mainPath) ?? PublicStorageUrl::try($mainPath),
                    'sort' => 0,
                ]);
            }
        }

        return array_values($items);
    }

    /** Relative path of the preferred product image on the public disk. */
    public function primaryImagePath(): ?string
    {
        foreach ([$this->main_image, $this->catalog_image_path] as $raw) {
            $path = $this->normalizePathStringOrArray($raw);
            if (! $path || Str::startsWith($path, ['http://', 'https://', '//'])) {
                continue;
            }

            $path = ltrim(preg_replace('#^storage/#', '', $path) ?? $path, '/');
            $candidates = array_values(array_unique(array_filter([
                $path,
                ! str_contains($path, '/') ? 'products/catalog/images/'.$path : null,
                ! str_contains($path, '/') ? 'products/main/'.$path : null,
            ])));

            foreach ($candidates as $candidate) {
                if (Storage::disk('public')->exists($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /** ~320px WebP/JPEG thumbnail for catalog cards; falls back to full image. */
    public function resolvedThumbUrl(): ?string
    {
        return PublicStorageUrl::try($this->image_thumb) ?? $this->display_image_url;
    }

    /**
     * First non-empty variant catalog_code, else product id as searchable code.
     */
    public function resolveSku(): string
    {
        if ($this->relationLoaded('variants')) {
            $code = $this->variants
                ->pluck('catalog_code')
                ->map(fn ($c) => trim((string) $c))
                ->first(fn ($c) => $c !== '');
            if (is_string($code) && $code !== '') {
                return $code;
            }
        } else {
            $code = $this->variants()
                ->whereNotNull('catalog_code')
                ->where('catalog_code', '!=', '')
                ->orderBy('id')
                ->value('catalog_code');
            if (is_string($code) && trim($code) !== '') {
                return trim($code);
            }
        }

        return (string) $this->id;
    }

    public function getCatalogPdfUrlAttribute(): ?string
    {
        return $this->resolveExistingPublicUrl($this->catalog_pdf_path);
    }

    /** ✅ فلاغات للواجهة */
    public function getHasCatalogImageAttribute(): bool
    {
        return (bool) $this->catalog_image_path;
    }

    public function getHasCatalogPdfAttribute(): bool
    {
        return (bool) $this->catalog_pdf_path;
    }

    /** تضمين المحسوبات في JSON */
    protected $appends = [
        'catalog_image_url',
        'catalog_pdf_url',
        'display_image_url',
        'has_catalog_image',
        'has_catalog_pdf',
    ];

    // --- Helpers ---
    private function normalizePathStringOrArray(mixed $value): ?string
    {
        if (is_array($value)) {
            // أحيانًا FileUpload بيرجع ['path' => '...'] أو ['url'=>'...']
            $value = $value['path'] ?? $value['url'] ?? null;
        }
        if (! is_string($value)) {
            return null;
        }
        $value = trim($value);

        return $value !== '' ? $value : null;
    }

    private function resolveExistingPublicUrl(mixed $raw): ?string
    {
        $path = $this->normalizePathStringOrArray($raw);
        if (! $path) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '//'])) {
            return $path;
        }

        $path = ltrim($path, '/');
        $path = preg_replace('#^storage/#', '', $path);

        $candidates = array_values(array_unique(array_filter([
            $path,
            ! str_contains($path, '/') ? 'products/catalog/images/'.$path : null,
            ! str_contains($path, '/') ? 'products/main/'.$path : null,
        ])));

        foreach ($candidates as $candidate) {
            if (Storage::disk('public')->exists($candidate)) {
                return Storage::disk('public')->url($candidate);
            }
        }

        return null;
    }

    private function toPublicUrl(?string $path): ?string
    {
        return $this->resolveExistingPublicUrl($path);
    }

    /** الحجم باللتر من الملي */
}
