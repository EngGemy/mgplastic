<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageHomePage;
use App\Models\Product;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\HomePageService;
use App\Services\ImageThumbnailService;
use App\Support\HomeImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PublicHomepageImageServeTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    protected array $diskFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->diskFiles as $path) {
            Storage::disk('public')->delete($path);
        }

        parent::tearDown();
    }

    public function test_public_disk_image_is_served_even_when_missing_from_public_storage(): void
    {
        $relative = 'home/serve-fallback-test.png';
        $this->putPublicPng($relative, 40, 40);
        $this->assertFileDoesNotExist(public_path('storage/'.$relative));

        $this->get('/storage/'.$relative)
            ->assertOk()
            ->assertHeader('content-type', 'image/png');
    }

    public function test_missing_public_image_returns_404_not_500(): void
    {
        $this->get('/storage/home/does-not-exist-20.png')
            ->assertNotFound();
    }

    public function test_public_storage_url_does_not_accept_uploads(): void
    {
        $this->put('/storage/home/should-not-write.png', [], ['CONTENT_TYPE' => 'image/png'])
            ->assertStatus(405);

        $this->assertFalse(Storage::disk('public')->exists('home/should-not-write.png'));
    }

    public function test_private_disk_is_not_served_from_the_public_storage_url(): void
    {
        Storage::disk('local')->put('home/secret-not-public.png', 'nope');

        $this->get('/storage/home/secret-not-public.png')
            ->assertNotFound();

        Storage::disk('local')->delete('home/secret-not-public.png');
    }

    public function test_homepage_html_is_not_cached_so_replaced_images_show_immediately(): void
    {
        $cacheControl = strtolower((string) $this->get('/')->assertOk()->headers->get('cache-control'));
        $this->assertStringContainsString('no-cache', $cacheControl);
    }

    public function test_storage_prefixed_paths_are_still_cache_busted(): void
    {
        $relative = 'home/orbit-slash-prefix.png';
        $this->putPublicPng($relative, 24, 24);

        $url = HomeImage::url('/storage/'.$relative);

        $this->assertNotNull($url);
        $this->assertStringContainsString('/storage/'.$relative, $url);
        $this->assertMatchesRegularExpression('/[?&]v=\d+/', $url);
    }

    public function test_home_image_url_is_cache_busted_and_points_at_the_uploaded_file(): void
    {
        $relative = 'home/orbit-cache-bust.png';
        $this->putPublicPng($relative, 32, 32);

        $url = HomeImage::url($relative);

        $this->assertNotNull($url);
        $this->assertStringContainsString('/storage/'.$relative, $url);
        $this->assertMatchesRegularExpression('/[?&]v=\d+/', $url);
    }

    public function test_large_homepage_png_is_converted_to_webp_on_save(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is required.');
        }

        $relative = 'home/orbit-large.png';
        $this->putPublicPng($relative, 1200, 1100);
        $this->assertTrue(Storage::disk('public')->exists($relative));

        $admin = User::factory()->create([
            'role' => 'super_admin',
            'is_active' => true,
            'is_approved' => true,
        ]);

        $page = Livewire::actingAs($admin)->test(ManageHomePage::class);
        $data = $page->get('data');
        $data['hero']['orbit'][0]['image'] = [$relative];

        $page->set('data', $data)
            ->call('save')
            ->assertHasNoFormErrors();

        $stored = WebsiteSetting::instance()->fresh()->home_content['hero']['orbit'][0]['image'] ?? null;
        $this->assertIsString($stored);
        $this->assertStringEndsWith('.webp', $stored);
        $this->assertTrue(Storage::disk('public')->exists($stored));
        $this->diskFiles[] = $stored;

        HomePageService::forget();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString($stored, $html);

        $this->get('/storage/'.$stored)->assertOk();
    }

    public function test_optimize_home_image_keeps_transparency_and_shrinks_png(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is required.');
        }

        $relative = 'home/cutout-optimize.png';
        $this->putPublicPng($relative, 1000, 900, true);

        $optimized = app(ImageThumbnailService::class)->optimizeHomeImage($relative);

        $this->assertSame('home/cutout-optimize.webp', $optimized);
        $this->assertTrue(Storage::disk('public')->exists($optimized));
        $this->assertFalse(Storage::disk('public')->exists($relative));
        $this->diskFiles[] = $optimized;

        $info = getimagesize(Storage::disk('public')->path($optimized));
        $this->assertNotFalse($info);
        $this->assertSame('image/webp', $info['mime']);
        $this->assertLessThanOrEqual(900, max($info[0], $info[1]));
    }

    public function test_replaced_product_home_image_is_on_the_homepage_immediately(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is required.');
        }

        $relative = 'home/product-cutout.png';
        $this->putPublicPng($relative, 640, 480);

        $product = Product::factory()->create([
            'show_on_home' => true,
            'home_sort' => 1,
        ]);
        $product->update(['home_image' => $relative]);

        $stored = (string) $product->fresh()->home_image;
        $this->assertStringEndsWith('.webp', $stored);
        $this->diskFiles[] = $stored;

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString($stored, $html);
        $this->assertStringNotContainsString('product-cutout.png', $html);
    }

    protected function putPublicPng(string $relative, int $width, int $height, bool $transparent = false): void
    {
        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        $fill = $transparent
            ? imagecolorallocatealpha($image, 0, 0, 0, 127)
            : imagecolorallocate($image, 240, 240, 240);
        imagefilledrectangle($image, 0, 0, $width, $height, $fill);
        if ($transparent) {
            $solid = imagecolorallocatealpha($image, 220, 220, 220, 0);
            imagefilledellipse($image, (int) ($width / 2), (int) ($height / 2), (int) ($width / 2), (int) ($height / 2), $solid);
        }

        $absolute = Storage::disk('public')->path($relative);
        if (! is_dir(dirname($absolute))) {
            mkdir(dirname($absolute), 0755, true);
        }
        imagepng($image, $absolute);
        imagedestroy($image);

        $this->diskFiles[] = $relative;
    }
}
