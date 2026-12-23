<?php

namespace App\Models;

use App\Support\PublicStorageUrl;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductCategory extends Model
{
    use HasFactory, Translatable;

    public $translatedAttributes = ['name', 'description'];

    protected $fillable = ['image', 'image_thumb', 'parent_id', 'slug', 'is_visible'];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (ProductCategory $category): void {
            if (! $category->wasChanged('is_visible') && ! $category->wasRecentlyCreated) {
                return;
            }

            try {
                app(\App\Services\HomeMobileLayoutService::class)->bumpVersion();
                app(\App\Services\ProductTypeService::class)->forgetHomeCountsCache();
            } catch (\Throwable) {
                // Home cache invalidation is best-effort during installs/tests.
            }
        });

        static::saving(function (ProductCategory $category): void {
            if ($category->isDirty('parent_id')) {
                $parentId = $category->parent_id !== null ? (int) $category->parent_id : null;
                if (static::parentWouldCreateCycle($category->id ? (int) $category->id : null, $parentId)) {
                    throw ValidationException::withMessages([
                        'parent_id' => ['لا يمكن اختيار أب يُنشئ حلقة في شجرة التصنيفات.'],
                    ]);
                }
            }
        });

        static::saved(function (ProductCategory $category): void {
            if (! $category->wasChanged('image')) {
                return;
            }

            $old = $category->getOriginal('image');
            if (filled($old) && $old !== $category->image) {
                Storage::disk('public')->delete($old);
            }

            if (! filled($category->image)) {
                return;
            }

            app(\App\Services\ImageOptimizer::class)->optimizeQuietly((string) $category->image);

            try {
                $thumb = app(\App\Services\ImageThumbnailService::class)
                    ->makeCategoryThumb((string) $category->image, 400);
                if ($thumb && $thumb !== $category->image_thumb) {
                    $oldThumb = $category->image_thumb;
                    $category->forceFill(['image_thumb' => $thumb])->saveQuietly();
                    if (filled($oldThumb) && $oldThumb !== $thumb) {
                        Storage::disk('public')->delete($oldThumb);
                    }
                }
            } catch (\Throwable) {
                // Thumbnail generation is best-effort; full image still serves.
            }
        });

        static::deleting(function (ProductCategory $category): void {
            foreach (['image', 'image_thumb'] as $field) {
                $path = $category->getAttribute($field);
                if (filled($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
        });
    }

    /**
     * True when setting $categoryId's parent to $parentId would create a cycle
     * (self-parent, ancestor loop, or attaching under an already-cyclic chain).
     */
    public static function parentWouldCreateCycle(?int $categoryId, ?int $parentId): bool
    {
        if ($parentId === null || $parentId <= 0) {
            return false;
        }

        if ($categoryId !== null && $parentId === $categoryId) {
            return true;
        }

        $seen = [];
        if ($categoryId !== null && $categoryId > 0) {
            $seen[$categoryId] = true;
        }

        $currentId = $parentId;
        $guard = 0;
        while ($currentId > 0 && $guard++ < 64) {
            if (isset($seen[$currentId])) {
                return true;
            }
            $seen[$currentId] = true;
            $currentId = (int) (static::query()->whereKey($currentId)->value('parent_id') ?? 0);
        }

        return false;
    }

    /**
     * Detach categories whose parent chain loops back. Safe to re-run.
     *
     * @return int number of categories whose parent_id was cleared
     */
    public static function breakParentCycles(): int
    {
        $fixed = 0;

        foreach (static::query()->whereNotNull('parent_id')->orderBy('id')->cursor() as $cat) {
            if ((int) $cat->parent_id === (int) $cat->id) {
                $cat->forceFill(['parent_id' => null])->saveQuietly();
                $fixed++;

                continue;
            }

            $seen = [(int) $cat->id => true];
            $walkId = (int) $cat->parent_id;
            $guard = 0;
            $cyclic = false;

            while ($walkId > 0 && $guard++ < 64) {
                if (isset($seen[$walkId])) {
                    $cyclic = true;
                    break;
                }
                $seen[$walkId] = true;
                $walkId = (int) (static::query()->whereKey($walkId)->value('parent_id') ?? 0);
            }

            if ($cyclic || $guard >= 64) {
                $cat->forceFill(['parent_id' => null])->saveQuietly();
                $fixed++;
            }
        }

        return $fixed;
    }

    /** Absolute image URL, or null when the file is missing (no broken links). */
    public function resolvedImageUrl(): ?string
    {
        return PublicStorageUrl::try($this->image);
    }

    /** ~400px WebP/JPEG thumbnail for mobile category cards. */
    public function resolvedThumbUrl(): ?string
    {
        return PublicStorageUrl::try($this->image_thumb) ?? $this->resolvedImageUrl();
    }

    /**
     * Small badge for system cards (EN / ASTM / …), derived from name/slug.
     */
    public function systemBadge(): ?string
    {
        $blob = mb_strtolower(trim(implode(' ', array_filter([
            (string) $this->slug,
            $this->normalizedDisplayName('ar'),
            $this->normalizedDisplayName('en'),
        ]))));

        return match (true) {
            // Gold system is not ASTM — check before american/astm keywords.
            Str::contains($blob, ['ذهب', 'gold']) => null,
            Str::contains($blob, ['اوروب', 'أوروب', 'europ', 'european'])
                || (bool) preg_match('/(^|[\s_\-])en([\s_\-]|$)/u', $blob) => 'EN',
            Str::contains($blob, ['امريك', 'أمريك', 'american', 'astm', 'schedule']) => 'ASTM',
            default => null,
        };
    }

    /**
     * Hex tint for home / catalog cards, derived from the category color or family.
     */
    public function displayColor(): string
    {
        $blob = mb_strtolower(trim(implode(' ', array_filter([
            (string) $this->slug,
            $this->normalizedDisplayName('ar'),
            $this->normalizedDisplayName('en'),
        ]))));

        return match (true) {
            Str::contains($blob, ['ذهب', 'gold']) => '#C9A227',
            Str::contains($blob, ['برتق', 'orange']) => '#F97316',
            Str::contains($blob, ['رماد', 'grey', 'gray']) => '#6B7280',
            Str::contains($blob, ['ابار', 'آبار', 'well']) => '#0F766E',
            Str::contains($blob, ['اوروب', 'أوروب', 'europ', 'european']) => '#2563EB',
            Str::contains($blob, ['امريك', 'أمريك', 'american', 'astm']) => '#1D4ED8',
            $this->isAccessoriesFamily() => '#059669',
            Str::contains($blob, ['انابيب', 'أنابيب', 'مواسير', 'pipe']) => '#1E40AF',
            default => '#0D80F2',
        };
    }

    /**
     * Short card blurb for mobile home / systems (plain text, ≤120 chars).
     */
    public function shortDescription(?string $locale = null): ?string
    {
        $locale = $locale ?: app()->getLocale();
        $raw = trim((string) (
            optional($this->translate('ar'))->description
            ?? optional($this->translate($locale))->description
            ?? optional($this->translate('en'))->description
            ?? ''
        ));

        if ($raw === '') {
            $raw = $this->defaultSystemBlurb();
        }

        if ($raw === '') {
            return null;
        }

        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($raw)) ?? '');
        $plain = self::normalizeArabicCatalogLabel($plain);

        return $plain !== '' ? Str::limit($plain, 120, '…') : null;
    }

    public function normalizedDisplayName(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();
        $name = trim((string) (
            optional($this->translate($locale))->name
            ?? optional($this->translate('ar'))->name
            ?? optional($this->translate('en'))->name
            ?? $this->slug
            ?? ('تصنيف #'.$this->id)
        ));

        return self::normalizeArabicCatalogLabel($name);
    }

    /**
     * Fix common Arabic catalog noise: typo الاوروربي, leading «حسب», trailing «-ملحقات».
     */
    public static function normalizeArabicCatalogLabel(string $value): string
    {
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        $value = str_replace(['الاوروربي', 'الأوروربي'], 'الاوروبي', $value);
        $value = preg_replace('/^حسب\s+/u', '', $value) ?? $value;
        $value = preg_replace('/\s*-ملحقات\b/u', '', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }

    protected function defaultSystemBlurb(): string
    {
        $blob = mb_strtolower(trim(implode(' ', array_filter([
            (string) $this->slug,
            $this->normalizedDisplayName('ar'),
            $this->normalizedDisplayName('en'),
        ]))));

        return match (true) {
            Str::contains($blob, ['اوروب', 'أوروب', 'europ']) => 'مقاسات ومواصفات · EN Standard',
            Str::contains($blob, ['امريك', 'أمريك', 'american', 'astm', 'schedule']) => 'Schedule / ASTM',
            Str::contains($blob, ['ذهب', 'gold']) => 'مواسير النظام الذهبي',
            Str::contains($blob, ['برتق', 'orange']) => 'نظام البرتقالي للصرف والتمديدات',
            Str::contains($blob, ['رماد', 'grey', 'gray']) => 'النظام الرمادي',
            Str::contains($blob, ['ابار', 'آبار', 'well']) => 'مواسير الآبار والطلمبات',
            default => '',
        };
    }

    // ✅ استخدم اسم العمود الحقيقي في جدول products
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'product_category_id'); // <-- غيّرها لو اسمك مختلف
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function scopeVisibleForApp(Builder $query): Builder
    {
        return $query
            ->where('is_visible', true)
            ->where(function (Builder $inner) {
                $inner->whereNull('parent_id')
                    ->orWhereHas('parent', fn (Builder $parent) => $parent->where('is_visible', true));
            });
    }

    public function isVisibleForApp(): bool
    {
        if (! (bool) ($this->is_visible ?? true)) {
            return false;
        }

        if (! $this->parent_id) {
            return true;
        }

        $parent = $this->relationLoaded('parent')
            ? $this->parent
            : $this->parent()->first();

        return $parent ? $parent->isVisibleForApp() : true;
    }

    public function tags(): HasMany
    {
        return $this->hasMany(ProductTag::class, 'product_category_id');
    }

    /**
     * @param  list<mixed>  $names
     */
    public function syncOwnedTagNames(array $names): void
    {
        $names = ProductTag::normalizeNames($names);
        $existing = $this->tags()->get()->keyBy(fn (ProductTag $tag) => mb_strtolower($tag->name));
        $keepIds = [];

        foreach ($names as $name) {
            $key = mb_strtolower($name);
            $tag = $existing->get($key);
            if ($tag) {
                if ($tag->name !== $name) {
                    $tag->name = $name;
                    $tag->save();
                }
            } else {
                $tag = $this->tags()->create(['name' => $name]);
            }
            $keepIds[] = $tag->id;
        }

        $this->tags()->whereNotIn('id', $keepIds === [] ? [0] : $keepIds)->delete();
    }

    // اختياري: اسم مترجم سريع
    public function getNameAttribute(): ?string
    {
        return optional($this->translate('ar'))->name
            ?? optional($this->translate(app()->getLocale()))->name
            ?? $this->slug;
    }

    /** إرجاع true لو التصنيف نفسه أو أي أب ليه يقع ضمن “Accessories / ملحقات” */
    public function isAccessoriesFamily(): bool
    {
        $node = $this;
        $seen = [];
        $guard = 0;

        // Guard against parent cycles (A→B→A) which previously hung POS then segfaulted.
        while ($node && $guard++ < 32) {
            $id = (int) ($node->id ?? 0);
            if ($id > 0) {
                if (isset($seen[$id])) {
                    break;
                }
                $seen[$id] = true;
            }

            $slug = Str::of((string) $node->slug)->lower()->toString();

            // Prefer eager-loaded translations; avoid extra queries on the hot POS path.
            $nameEn = '';
            $nameAr = '';
            if ($node->relationLoaded('translations')) {
                foreach ($node->translations as $tr) {
                    $locale = strtolower((string) ($tr->locale ?? ''));
                    $name = mb_strtolower((string) ($tr->name ?? ''));
                    if ($locale === 'en') {
                        $nameEn = $name;
                    }
                    if ($locale === 'ar') {
                        $nameAr = $name;
                    }
                }
            } else {
                $nameEn = mb_strtolower((string) optional($node->translate('en'))->name);
                $nameAr = mb_strtolower((string) optional($node->translate('ar'))->name);
            }

            if (Str::contains($slug, 'accessor') || Str::contains($nameEn, 'accessor')
                || Str::contains($slug, 'ملحق') || Str::contains($nameAr, 'ملحق')) {
                return true;
            }

            if (! $node->parent_id) {
                break;
            }

            $node = $node->relationLoaded('parent')
                ? $node->parent
                : $node->parent()->with('translations')->first();
        }

        return false;
    }
}
