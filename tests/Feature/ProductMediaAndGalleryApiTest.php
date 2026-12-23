<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductMediaAndGalleryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_show_uses_main_image_when_gallery_is_empty(): void
    {
        $product = Product::factory()->create([
            'main_image' => 'products/main/elbow.png',
            'catalog_image_path' => 'products/catalog/images/old-catalog.png',
        ]);

        $this->getJson('/api/v1/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('data.images.0.path', 'products/main/elbow.png')
            ->assertJsonPath('data.images.0.sort', 0);
    }

    public function test_product_show_keeps_extra_gallery_images_after_main_image(): void
    {
        $product = Product::factory()->create([
            'main_image' => 'products/main/elbow.png',
        ]);
        ProductImage::query()->create([
            'product_id' => $product->id,
            'image' => 'products/gallery/side.png',
            'sort' => 1,
        ]);

        $images = $this->getJson('/api/v1/products/'.$product->id)
            ->assertOk()
            ->json('data.images');

        $this->assertSame('products/main/elbow.png', $images[0]['path'] ?? null);
        $this->assertSame('products/gallery/side.png', $images[1]['path'] ?? null);
    }

    public function test_admin_can_delete_catalog_image_from_product_edit(): void
    {
        $product = Product::factory()->create([
            'catalog_image_path' => 'products/catalog/images/keep-me.png',
            'catalog_image_mime' => 'image/png',
            'points_per_unit' => 1,
            'point_value_type' => 'fixed',
            'point_value_fixed' => 0.05,
        ]);

        Livewire::actingAs($this->admin())
            ->test(EditProduct::class, ['record' => $product->getKey()])
            ->assertSuccessful()
            ->fillForm([
                'catalog_image_path' => null,
                'points_per_unit' => 1,
                'point_value_type' => 'fixed',
                'point_value_fixed' => 0.05,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($product->fresh()->catalog_image_path);
    }

    public function test_admin_can_delete_gallery_image_from_product_edit(): void
    {
        $product = Product::factory()->create([
            'points_per_unit' => 1,
            'point_value_type' => 'fixed',
            'point_value_fixed' => 0.05,
        ]);
        $image = ProductImage::query()->create([
            'product_id' => $product->id,
            'image' => 'products/gallery/remove-me.png',
            'sort' => 0,
        ]);

        Livewire::actingAs($this->admin())
            ->test(EditProduct::class, ['record' => $product->getKey()])
            ->assertSuccessful()
            ->fillForm([
                'images' => [],
                'points_per_unit' => 1,
                'point_value_type' => 'fixed',
                'point_value_fixed' => 0.05,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
    }

    protected function admin(): User
    {
        return User::factory()->create([
            'role' => 'super_admin',
            'is_active' => true,
            'is_approved' => true,
        ]);
    }
}
