<?php

namespace Tests\Feature;

use App\Services\ImageOptimizer;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OptimizeMediaCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_oversized_jpeg_is_resized_in_place_keeping_its_path(): void
    {
        $this->putNoisyImage('products/main/big.jpg', 3000, 2000, 'jpeg');
        $before = Storage::disk('public')->size('products/main/big.jpg');

        $this->artisan('media:optimize')->assertSuccessful();

        $path = Storage::disk('public')->path('products/main/big.jpg');
        [$width, $height, $type] = getimagesize($path);

        $this->assertSame(2000, max($width, $height));
        $this->assertSame(IMAGETYPE_JPEG, $type);
        $this->assertLessThan($before, filesize($path));
    }

    public function test_png_keeps_transparency_and_format(): void
    {
        $this->putNoisyImage('categories/cat.png', 2400, 2400, 'png', transparentCorner: true);

        $this->artisan('media:optimize')->assertSuccessful();

        $path = Storage::disk('public')->path('categories/cat.png');
        [$width, , $type] = getimagesize($path);
        $this->assertSame(2000, $width);
        $this->assertSame(IMAGETYPE_PNG, $type);

        $img = imagecreatefrompng($path);
        $alpha = (imagecolorat($img, 0, 0) >> 24) & 0x7F;
        $this->assertSame(127, $alpha);
    }

    public function test_dry_run_and_thumbnail_folders_are_left_untouched(): void
    {
        $this->putNoisyImage('products/main/a.jpg', 2600, 1800, 'jpeg');
        $this->putNoisyImage('products/thumbs/a_320.jpg', 2600, 1800, 'jpeg');
        $original = Storage::disk('public')->get('products/main/a.jpg');
        $thumb = Storage::disk('public')->get('products/thumbs/a_320.jpg');

        $this->artisan('media:optimize', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame($original, Storage::disk('public')->get('products/main/a.jpg'));

        $this->artisan('media:optimize')->assertSuccessful();
        $this->assertSame($thumb, Storage::disk('public')->get('products/thumbs/a_320.jpg'));
    }

    public function test_second_run_does_not_reencode_already_optimized_files(): void
    {
        $this->putNoisyImage('sliders/s.jpg', 3000, 1500, 'jpeg');

        $this->artisan('media:optimize')->assertSuccessful();
        $afterFirst = Storage::disk('public')->get('sliders/s.jpg');

        $result = app(ImageOptimizer::class)->optimize('sliders/s.jpg');

        $this->assertSame('skipped', $result['status']);
        $this->assertSame($afterFirst, Storage::disk('public')->get('sliders/s.jpg'));
    }

    protected function putNoisyImage(string $path, int $w, int $h, string $format, bool $transparentCorner = false): void
    {
        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, false);
        imagesavealpha($img, true);

        for ($y = 0; $y < $h; $y += 4) {
            for ($x = 0; $x < $w; $x += 4) {
                imagefilledrectangle($img, $x, $y, $x + 3, $y + 3, imagecolorallocate($img, ($x * 7) % 256, ($y * 3) % 256, ($x + $y) % 256));
            }
        }

        if ($transparentCorner) {
            imagefilledrectangle($img, 0, 0, 200, 200, imagecolorallocatealpha($img, 0, 0, 0, 127));
        }

        $absolute = Storage::disk('public')->path($path);
        if (! is_dir(dirname($absolute))) {
            mkdir(dirname($absolute), 0755, true);
        }

        $format === 'png' ? imagepng($img, $absolute, 0) : imagejpeg($img, $absolute, 100);
        imagedestroy($img);
    }
}
