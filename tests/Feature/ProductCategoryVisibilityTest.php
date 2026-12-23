<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductCategoryResource\Pages\EditProductCategory;
use App\Filament\Resources\ProductCategoryResource\Pages\ListProductCategories;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\HomeMobileLayoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductCategoryVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_hidden_category_is_omitted_from_app_category_lists_and_home(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        $pipes = ProductCategory::factory()->create(['slug' => 'pipes', 'is_visible' => true]);
        $pipes->translateOrNew('ar')->name = 'قسم الأنابيب';
        $pipes->save();

        $en = ProductCategory::factory()->create([
            'slug' => 'european-en',
            'parent_id' => $pipes->id,
            'is_visible' => true,
        ]);
        $en->translateOrNew('ar')->name = 'النظام الأوروبي';
        $en->save();

        $empty = ProductCategory::factory()->create([
            'slug' => 'empty-color',
            'parent_id' => $pipes->id,
            'is_visible' => false,
        ]);
        $empty->translateOrNew('ar')->name = 'قسم فاضي';
        $empty->save();

        $headers = ['Accept-Language' => 'ar'];

        $this->getJson('/api/v1/products/categories', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.id', $pipes->id)
            ->assertJsonCount(1, 'data.0.children')
            ->assertJsonPath('data.0.children.0.id', $en->id);

        $this->getJson('/api/v1/products/category/'.$empty->id, $headers)
            ->assertNotFound();

        app(HomeMobileLayoutService::class)->forgetCache();

        $main = collect($this->getJson('/api/v1/mobile/home/layout?role=plumber')->json('data.sections'))
            ->firstWhere('type', 'main_sections');

        $this->assertNotNull($main);
        $mainIds = collect($main['items'])->pluck('id')->all();
        $this->assertContains($pipes->id, $mainIds);
        $this->assertContains($en->id, $mainIds);
        $this->assertNotContains($empty->id, $mainIds);
    }

    public function test_hiding_parent_hides_children_and_their_products(): void
    {
        $parent = ProductCategory::factory()->create(['is_visible' => false]);
        $child = ProductCategory::factory()->create([
            'parent_id' => $parent->id,
            'is_visible' => true,
        ]);
        $product = Product::factory()->create(['product_category_id' => $child->id]);

        $this->getJson('/api/v1/products/categories')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/v1/products/category/'.$child->id)
            ->assertNotFound();

        $this->getJson('/api/v1/products?category_id='.$child->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->getJson('/api/v1/products/'.$product->id)
            ->assertNotFound();
    }

    public function test_admin_can_toggle_category_visibility_from_the_list(): void
    {
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'is_active' => true,
            'is_approved' => true,
        ]);

        $category = ProductCategory::factory()->create(['is_visible' => true]);
        $category->translateOrNew('ar')->name = 'تصنيف تجريبي';
        $category->save();

        Livewire::actingAs($admin)
            ->test(ListProductCategories::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$category])
            ->assertSee('ظاهر في التطبيق')
            ->call('updateTableColumnState', 'is_visible', (string) $category->getKey(), false)
            ->assertSuccessful();

        $this->assertFalse($category->fresh()->is_visible);

        $category->update(['is_visible' => true]);

        Livewire::actingAs($admin)
            ->test(EditProductCategory::class, ['record' => $category->getRouteKey()])
            ->assertSuccessful()
            ->fillForm([
                'slug' => $category->slug,
                'name_en' => $category->translate('en')?->name ?? 'Test category',
                'name_ar' => $category->translate('ar')?->name ?? 'تصنيف تجريبي',
                'is_visible' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse($category->fresh()->is_visible);

        $this->getJson('/api/v1/products/categories')
            ->assertOk()
            ->assertJsonMissing(['id' => $category->id]);
    }
}
