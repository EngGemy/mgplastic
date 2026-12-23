<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductTag;
use App\Models\User;
use App\Services\MediaThumbnails;
use App\Support\PublicStorageUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MediaThumbnailsTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    protected array $publicCopies = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        PublicStorageUrl::flushCache();
    }

    protected function tearDown(): void
    {
        foreach ($this->publicCopies as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    public function test_banner_thumbnail_is_1200px_webp_keeping_proportions(): void
    {
        $name = $this->uniqueName();
        $this->putImage("sliders/{$name}.png", 3000, 1500);

        $thumb = app(MediaThumbnails::class)->generate("sliders/{$name}.png");

        $this->assertSame("thumbs/1200/sliders/{$name}.webp", $thumb);
        [$width, $height, $type] = getimagesize(Storage::disk('public')->path($thumb));
        $this->assertSame([1200, 600, IMAGETYPE_WEBP], [$width, $height, $type]);
    }

    public function test_small_images_are_not_enlarged_and_unknown_folders_are_skipped(): void
    {
        $name = $this->uniqueName();
        $this->putImage("tags/{$name}.png", 100, 80);

        $thumb = app(MediaThumbnails::class)->generate("tags/{$name}.png");

        [$width, $height] = getimagesize(Storage::disk('public')->path($thumb));
        $this->assertSame([100, 80], [$width, $height]);
        $this->assertNull(app(MediaThumbnails::class)->thumbPath('ocr-uploads/scan.png'));
        $this->assertNull(app(MediaThumbnails::class)->thumbPath('thumbs/1200/sliders/a.webp'));
    }

    public function test_product_and_category_thumbs_reuse_the_image_thumb_convention(): void
    {
        $thumbs = app(MediaThumbnails::class);

        $this->assertSame('products/thumbs/abc_320.webp', $thumbs->thumbPath('products/catalog/images/abc.png'));
        $this->assertSame('categories/thumbs/abc_400.webp', $thumbs->thumbPath('categories/abc.png'));
    }

    public function test_api_responses_get_thumb_url_next_to_every_image_url(): void
    {
        $name = $this->uniqueName();
        $this->putImage("events/{$name}.jpg", 2000, 1000);
        $thumb = app(MediaThumbnails::class)->generate("events/{$name}.jpg");
        $this->makeReachable("events/{$name}.jpg");
        $this->makeReachable($thumb);

        $imageUrl = Storage::disk('public')->url("events/{$name}.jpg");

        Route::middleware('api')->get('/api/v1/__thumb-test', fn () => response()->json([
            'data' => [
                'sections' => [[
                    'settings' => (object) ['image_url' => $imageUrl],
                    'items' => [
                        ['image_url' => $imageUrl, 'comparison_image_url' => null],
                        ['image_url' => $imageUrl, 'thumb_url' => 'kept'],
                        ['image_url' => null],
                    ],
                ]],
                'popup' => ['image_url' => 'https://cdn.example.com/a.png'],
            ],
        ]));

        $res = $this->getJson('/api/v1/__thumb-test')->assertOk();
        $thumbUrl = Storage::disk('public')->url($thumb);

        $res->assertJsonPath('data.sections.0.settings.thumb_url', $thumbUrl)
            ->assertJsonPath('data.sections.0.items.0.thumb_url', $thumbUrl)
            ->assertJsonPath('data.sections.0.items.0.comparison_thumb_url', null)
            ->assertJsonPath('data.sections.0.items.1.thumb_url', 'kept')
            ->assertJsonPath('data.sections.0.items.2.thumb_url', null)
            ->assertJsonPath('data.popup.thumb_url', null)
            ->assertJsonPath('data.sections.0.items.0.image_url', $imageUrl);
    }

    public function test_tag_icon_uses_the_small_thumbnail_when_it_exists(): void
    {
        $name = $this->uniqueName();
        $this->putImage("tags/{$name}.png", 2048, 2048);
        $this->makeReachable("tags/{$name}.png");

        $tag = ProductTag::query()->create([
            'product_category_id' => ProductCategory::factory()->create()->id,
            'name' => '1 بوصه',
            'image' => "tags/{$name}.png",
        ]);

        $thumb = "thumbs/150/tags/{$name}.webp";
        $this->assertTrue(Storage::disk('public')->exists($thumb), 'Saving the tag builds its thumbnail');
        $this->makeReachable($thumb);
        PublicStorageUrl::flushCache();

        $this->assertStringEndsWith($thumb, (string) $tag->resolvedIconUrl());
        $this->assertStringEndsWith("tags/{$name}.png", (string) $tag->resolvedImageUrl());
    }

    public function test_compact_catalog_drops_repeated_lists_and_products_inside_groups(): void
    {
        $plumber = User::factory()->create(['role' => 'plumber', 'is_approved' => true, 'is_active' => true]);
        $category = ProductCategory::factory()->create();
        $product = Product::factory()->create(['product_category_id' => $category->id, 'points_per_unit' => 1]);
        ProductTag::syncNamesOntoProduct($product, ['1 بوصه']);
        Sanctum::actingAs($plumber);

        $res = $this->getJson('/api/v1/mobile/plumber/products?page=1&per_page=20&compact=1')->assertOk();

        $this->assertNull($res->json('items'));
        $this->assertNull($res->json('groups'));
        $this->assertNull($res->json('size_groups'));
        $this->assertNull($res->json('data.size_groups'));
        $this->assertNull($res->json('data.categories'));
        $this->assertNotEmpty($res->json('data.items'));
        $this->assertNotNull($res->json('data.pagination'));
        $this->assertNotNull($res->json('data.units'));

        $group = $res->json('data.groups.0');
        $this->assertSame('1 بوصه', $group['tag']);
        $this->assertSame(0, $group['order']);
        $this->assertArrayNotHasKey('items', $group);
        $this->assertArrayHasKey('icon_url', $group);

        $this->assertNull($res->json('data.items.0.thumb_url'), 'Missing thumbnail is null, not the original');
    }

    public function test_media_thumbs_command_backfills_existing_uploads(): void
    {
        $name = $this->uniqueName();
        $this->putImage("promo-banners/{$name}.png", 1600, 900);
        $this->putImage("profile_photos/{$name}.jpg", 900, 900);

        $this->artisan('media:thumbs')->assertSuccessful();

        Storage::disk('public')->assertExists("thumbs/1200/promo-banners/{$name}.webp");
        Storage::disk('public')->assertExists("thumbs/200/profile_photos/{$name}.webp");
    }

    protected function uniqueName(): string
    {
        return 'thumb-test-'.Str::lower(Str::random(10));
    }

    protected function putImage(string $path, int $w, int $h): void
    {
        $img = imagecreatetruecolor($w, $h);
        imagefilledrectangle($img, 0, 0, $w, $h, imagecolorallocate($img, 30, 120, 60));

        $absolute = Storage::disk('public')->path($path);
        if (! is_dir(dirname($absolute))) {
            mkdir(dirname($absolute), 0755, true);
        }

        str_ends_with($path, '.png') ? imagepng($img, $absolute) : imagejpeg($img, $absolute);
        imagedestroy($img);
    }

    /** PublicStorageUrl also requires the file under public/storage (storage:link). */
    protected function makeReachable(string $relative): void
    {
        $full = public_path('storage/'.$relative);
        if (! is_dir(dirname($full))) {
            mkdir(dirname($full), 0777, true);
        }
        file_put_contents($full, 'x');
        $this->publicCopies[] = $full;
    }
}
