<?php

namespace Tests\Feature;

use App\Models\HomeLayoutSection;
use App\Models\HomeMobileSetting;
use App\Models\User;
use App\Services\HomeMobileLayoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileHomeLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_layout_returns_version_and_sections_for_guest(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        $this->getJson('/api/v1/mobile/home/layout')
            ->assertOk()
            ->assertJsonPath('data.role', 'guest')
            ->assertJsonStructure([
                'data' => [
                    'version',
                    'role',
                    'sections',
                    'banner' => ['title', 'cta_text', 'is_active'],
                    'titles' => ['main_sections', 'new_products', 'stores'],
                    'product_types',
                    'highlights',
                ],
            ]);

        $sections = $this->getJson('/api/v1/mobile/home/layout')->json('data.sections');
        $this->assertIsArray($sections);
        $this->assertNotEmpty($sections);
        $this->assertArrayHasKey('key', $sections[0]);
        $this->assertArrayHasKey('type', $sections[0]);
    }

    public function test_authenticated_plumber_gets_plumber_sections(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        $plumber = User::factory()->create(['role' => 'plumber', 'is_approved' => true, 'is_active' => true]);
        Sanctum::actingAs($plumber);

        $res = $this->getJson('/api/v1/mobile/home/layout')
            ->assertOk()
            ->assertJsonPath('data.role', 'plumber');

        $types = collect($res->json('data.sections'))->pluck('type')->all();
        $this->assertContains('quick_actions', $types);
        $this->assertContains('reputation', $types);
        $this->assertNotContains('shop_quick_links', $types);
    }

    public function test_retail_trader_sees_featured_wholesalers_not_quick_actions(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        $trader = User::factory()->create(['role' => 'retail_trader', 'is_approved' => true, 'is_active' => true]);
        Sanctum::actingAs($trader);

        $types = collect($this->getJson('/api/v1/mobile/home/layout')->json('data.sections'))->pluck('type');
        $this->assertTrue($types->contains('featured_wholesalers') || $types->contains('shop_quick_links'));
        $this->assertFalse($types->contains('quick_actions'));
    }

    public function test_disabling_section_removes_it_from_layout(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        HomeLayoutSection::query()->where('key', 'events')->update(['is_active' => false]);
        app(HomeMobileLayoutService::class)->forgetCache();

        $types = collect($this->getJson('/api/v1/mobile/home/layout?role=plumber')->json('data.sections'))
            ->pluck('type');

        $this->assertFalse($types->contains('events'));
    }

    public function test_bump_version_on_settings_change_path(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();
        $before = (int) HomeMobileSetting::instance()->layout_version;
        $after = app(HomeMobileLayoutService::class)->bumpVersion();
        $this->assertSame($before + 1, $after);
    }

    public function test_settings_exposes_home_layout_url(): void
    {
        $this->getJson('/api/v1/mobile/settings')
            ->assertOk()
            ->assertJsonPath('data.home.layout', url('/api/v1/mobile/home/layout'));
    }

    public function test_app_sourced_sections_have_null_items(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        $wallet = collect($this->getJson('/api/v1/mobile/home/layout?role=plumber')->json('data.sections'))
            ->firstWhere('type', 'wallet');

        $this->assertNotNull($wallet);
        $this->assertNull($wallet['items']);
    }

    public function test_plumber_quick_actions_match_sample_keys(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        $section = collect($this->getJson('/api/v1/mobile/home/layout?role=plumber')->json('data.sections'))
            ->firstWhere('type', 'quick_actions');

        $this->assertNotNull($section);
        $keys = collect($section['items'])->pluck('key')->all();
        $this->assertSame(['orders', 'works', 'notifications', 'support'], $keys);
    }

    public function test_guest_starts_with_search_not_wallet(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        $types = collect($this->getJson('/api/v1/mobile/home/layout')->json('data.sections'))
            ->pluck('type')
            ->all();

        $this->assertSame('search', $types[0] ?? null);
        $this->assertNotContains('wallet', $types);
    }

    public function test_plumber_wallet_comes_before_search(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        $types = collect($this->getJson('/api/v1/mobile/home/layout?role=plumber')->json('data.sections'))
            ->pluck('type')
            ->all();

        $wallet = array_search('wallet', $types, true);
        $search = array_search('search', $types, true);

        $this->assertNotFalse($wallet);
        $this->assertNotFalse($search);
        $this->assertLessThan($search, $wallet);
    }

    public function test_trader_shop_links_include_sample_featured_cards(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        $trader = User::factory()->create(['role' => 'retail_trader', 'is_approved' => true, 'is_active' => true]);
        Sanctum::actingAs($trader);

        $section = collect($this->getJson('/api/v1/mobile/home/layout')->json('data.sections'))
            ->firstWhere('type', 'shop_quick_links');

        $this->assertNotNull($section);
        $keys = collect($section['items'])->pluck('key');
        $this->assertTrue($keys->contains('myPlumbers'));
        $this->assertTrue($keys->contains('orderWholesale'));
        $featured = collect($section['items'])->where('is_featured', true);
        $this->assertGreaterThanOrEqual(4, $featured->count());
    }

    public function test_new_products_include_media_type(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        // Without promotions DB rows the section may be omitted — ensure mapper shape when present.
        \App\Models\ProductPromotion::query()->create([
            'title' => 'عرض تجريبي',
            'subtitle' => 'اختبار',
            'media_type' => 'video',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        app(HomeMobileLayoutService::class)->forgetCache();

        $section = collect($this->getJson('/api/v1/mobile/home/layout?role=guest')->json('data.sections'))
            ->firstWhere('type', 'new_products');

        $this->assertNotNull($section);
        $this->assertSame('video', $section['items'][0]['media_type'] ?? null);
    }

    public function test_authenticated_plumber_gets_personal_reputation_card(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        $plumber = User::factory()->create(['role' => 'plumber', 'is_approved' => true, 'is_active' => true]);
        Sanctum::actingAs($plumber);

        $section = collect($this->getJson('/api/v1/mobile/home/layout')->json('data.sections'))
            ->firstWhere('type', 'reputation');

        $this->assertNotNull($section);
        $this->assertIsArray($section['items']);
        $this->assertNotEmpty($section['items']);
        $card = $section['items'][0];
        $this->assertArrayHasKey('score', $card);
        $this->assertArrayHasKey('level', $card);
        $this->assertArrayHasKey('level_label', $card);
        $this->assertArrayHasKey('stars', $card);
        $this->assertArrayHasKey('badge', $card);
        $this->assertSame('mgplastic://reputation', $card['link'] ?? null);
    }

    public function test_plumber_and_guest_do_not_get_product_type_links(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        $pipes = \App\Models\ProductCategory::query()->create(['slug' => 'pipes', 'parent_id' => null]);
        $pipes->translateOrNew('ar')->name = 'مواسير';
        $pipes->save();

        $en = \App\Models\ProductCategory::query()->create(['slug' => 'european-en', 'parent_id' => $pipes->id]);
        $en->translateOrNew('ar')->name = 'النظام الأوروبي';
        $en->save();

        $astm = \App\Models\ProductCategory::query()->create(['slug' => 'american-astm', 'parent_id' => $pipes->id]);
        $astm->translateOrNew('ar')->name = 'النظام الأمريكي';
        $astm->save();

        $acc = \App\Models\ProductCategory::query()->create(['slug' => 'accessories', 'parent_id' => null]);
        $acc->translateOrNew('ar')->name = 'الملحقات';
        $acc->save();

        app(HomeMobileLayoutService::class)->forgetCache();

        $plumber = $this->getJson('/api/v1/mobile/home/layout?role=plumber')->json('data');
        $this->assertSame([], $plumber['product_types']);

        $main = collect($plumber['sections'])->firstWhere('type', 'main_sections');
        $this->assertNotNull($main);
        $this->assertSame('كل التصنيفات', $main['title']);
        $mainIds = collect($main['items'])->pluck('id')->all();
        $this->assertContains($pipes->id, $mainIds);
        $this->assertContains($en->id, $mainIds);
        $this->assertContains($astm->id, $mainIds);
        $this->assertContains($acc->id, $mainIds);
        foreach ($main['items'] as $item) {
            $this->assertStringStartsWith('mgplastic://category/', $item['link']);
            $this->assertStringNotContainsString('product_type', $item['link']);
            $this->assertArrayHasKey('color', $item);
            $this->assertArrayHasKey('children', $item);
        }

        $pipesSection = collect($plumber['sections'])->firstWhere('type', 'pipe_systems');
        $this->assertNotNull($pipesSection);
        $badges = collect($pipesSection['items'])->pluck('badge')->filter()->values()->all();
        $this->assertContains('EN', $badges);
        $this->assertContains('ASTM', $badges);
        $this->assertCount(2, $pipesSection['items']);

        $trader = User::factory()->create(['role' => 'retail_trader', 'is_approved' => true, 'is_active' => true]);
        Sanctum::actingAs($trader);
        app(HomeMobileLayoutService::class)->forgetCache();

        $traderMain = collect($this->getJson('/api/v1/mobile/home/layout')->json('data.sections'))
            ->firstWhere('type', 'main_sections');
        $this->assertNotNull($traderMain);
        $this->assertNotEmpty($traderMain['items']);
        $this->assertStringContainsString('product_type', $traderMain['items'][0]['link']);
    }

    public function test_plumber_main_sections_include_all_categories_and_colors(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        HomeLayoutSection::query()->where('type', 'main_sections')->update([
            'title' => 'البحث عن المنتجات حسب الصوره',
            'limit' => 24,
        ]);

        $pipes = \App\Models\ProductCategory::query()->create(['slug' => 'pipes', 'parent_id' => null]);
        $pipes->translateOrNew('ar')->name = 'قسم الأنابيب';
        $pipes->save();

        $en = \App\Models\ProductCategory::query()->create(['slug' => 'european-en', 'parent_id' => $pipes->id]);
        $en->translateOrNew('ar')->name = 'النظام الأوروبي';
        $en->save();

        $orange = \App\Models\ProductCategory::query()->create(['slug' => 'orange-pipes', 'parent_id' => $pipes->id]);
        $orange->translateOrNew('ar')->name = 'مواسير البرتقالي';
        $orange->save();

        $gray = \App\Models\ProductCategory::query()->create(['slug' => 'gray-pipes', 'parent_id' => $pipes->id]);
        $gray->translateOrNew('ar')->name = 'مواسير الرمادي';
        $gray->save();

        $gold = \App\Models\ProductCategory::query()->create(['slug' => 'gold-pipes', 'parent_id' => $pipes->id]);
        $gold->translateOrNew('ar')->name = 'مواسير الذهبي';
        $gold->save();

        $acc = \App\Models\ProductCategory::query()->create(['slug' => 'accessories', 'parent_id' => null]);
        $acc->translateOrNew('ar')->name = 'قسم الملحقات';
        $acc->save();

        $accEn = \App\Models\ProductCategory::query()->create(['slug' => 'accessories-en', 'parent_id' => $acc->id]);
        $accEn->translateOrNew('ar')->name = 'النظام الأوروبي';
        $accEn->save();

        app(HomeMobileLayoutService::class)->forgetCache();

        $payload = $this->getJson('/api/v1/mobile/home/layout?role=plumber')->json('data');
        $main = collect($payload['sections'])->firstWhere('type', 'main_sections');

        $this->assertNotNull($main);
        $this->assertSame('كل التصنيفات', $main['title']);

        $ids = collect($main['items'])->pluck('id')->all();
        foreach ([$pipes->id, $en->id, $orange->id, $gray->id, $gold->id, $acc->id, $accEn->id] as $id) {
            $this->assertContains($id, $ids);
        }

        $orangeItem = collect($main['items'])->firstWhere('id', $orange->id);
        $this->assertSame('#F97316', $orangeItem['color'] ?? null);
        $this->assertSame($pipes->id, $orangeItem['parent_id'] ?? null);
        $this->assertSame('قسم الأنابيب', $orangeItem['subtitle'] ?? null);

        $pipesRoot = collect($main['items'])->firstWhere('id', $pipes->id);
        $childIds = collect($pipesRoot['children'] ?? [])->pluck('id')->all();
        $this->assertContains($orange->id, $childIds);
        $this->assertContains($gray->id, $childIds);
        $this->assertContains($gold->id, $childIds);

        $pipesSection = collect($payload['sections'])->firstWhere('type', 'pipe_systems');
        $pipeIds = collect($pipesSection['items'] ?? [])->pluck('id')->all();
        $this->assertContains($en->id, $pipeIds);
        $this->assertContains($orange->id, $pipeIds);
        $this->assertContains($gray->id, $pipeIds);
        $this->assertContains($gold->id, $pipeIds);
        $this->assertNotContains($accEn->id, $pipeIds);
    }

    public function test_plumber_home_stores_lists_retail_traders_only(): void
    {
        app(HomeMobileLayoutService::class)->ensureSeeded();

        $retail = User::factory()->create([
            'role' => 'retail_trader',
            'is_approved' => true,
            'is_active' => true,
            'brand_name' => 'قطاعي تجريبي',
        ]);
        User::factory()->create([
            'role' => 'wholesale_distributor',
            'is_approved' => true,
            'is_active' => true,
            'brand_name' => 'جملة تجريبي',
            'is_central_warehouse' => false,
        ]);
        User::factory()->create([
            'role' => 'wholesale_distributor',
            'is_approved' => true,
            'is_active' => true,
            'brand_name' => 'مخزن الدعوة',
            'is_central_warehouse' => true,
        ]);

        $plumber = User::factory()->create(['role' => 'plumber', 'is_approved' => true, 'is_active' => true]);
        Sanctum::actingAs($plumber);
        app(HomeMobileLayoutService::class)->forgetCache();

        $stores = collect($this->getJson('/api/v1/mobile/home/layout')->json('data.sections'))
            ->firstWhere('type', 'stores');

        $this->assertNotNull($stores);
        $ids = collect($stores['items'] ?? [])->pluck('id')->all();
        $roles = collect($stores['items'] ?? [])->pluck('role')->unique()->values()->all();

        $this->assertContains($retail->id, $ids);
        $this->assertSame(['retail_trader'], $roles);
    }
}
