<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageHomePage;
use App\Filament\Resources\HomeMapCityResource\Pages\ListHomeMapCities;
use App\Models\HomeMapCity;
use App\Models\Product;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\HomePageService;
use App\Support\HomeContentDefaults;
use App\Support\HomeText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        HomePageService::forget();
    }

    protected function admin(): User
    {
        return User::factory()->create([
            'role' => 'super_admin',
            'is_active' => true,
            'is_approved' => true,
        ]);
    }

    /** @return array<string, mixed> decoded window.MG_HOME */
    protected function config(string $html): array
    {
        $this->assertMatchesRegularExpression('/window\.MG_HOME = (\{.*?\});<\/script>/s', $html);
        preg_match('/window\.MG_HOME = (\{.*?\});<\/script>/s', $html, $m);

        return json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_home_renders_the_design_defaults(): void
    {
        $response = $this->get('/')->assertOk();

        $response->assertSee('صُنعت في ليبيا.', false)
            ->assertSee('لتدوم في كل بيت.', false)
            ->assertSee('ثلاث شهادات دولية، ومختبر لا يمرّر شيئًا.', false)
            ->assertSee('<span class="ltr">110</span>', false)
            ->assertSee('css/home.css', false)
            ->assertSee('js/home.js', false);

        $config = $this->config($response->getContent());
        $this->assertSame('218947007555', $config['wa']);
        $this->assertCount(20, $config['products']);
        $this->assertCount(11, $config['cities']);
        $this->assertCount(10, $config['orbit']);
        $this->assertSame('مصراتة', $config['cities'][0]['n']);
    }

    public function test_admin_edited_text_overrides_defaults_but_blank_values_fall_back(): void
    {
        WebsiteSetting::instance()->update(['home_content' => [
            'hero' => ['line1' => 'عنوان مخصص من اللوحة', 'line2' => ''],
        ]]);

        $this->get('/')->assertOk()
            ->assertSee('عنوان مخصص من اللوحة')
            ->assertSee('لتدوم في كل بيت.');
    }

    public function test_edited_text_is_escaped_and_markers_are_supported(): void
    {
        WebsiteSetting::instance()->update(['home_content' => [
            'hero' => [
                'line1' => '<script>alert(1)</script>',
                'sub' => 'أكثر من [[*300]] منتج',
            ],
        ]]);

        $this->get('/')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('<b style="color:#fff" class="ltr">300</b>', false);

        $this->assertSame('أكثر من 300 منتج', HomeText::plain('أكثر من [[*300]] منتج'));
    }

    public function test_saving_settings_clears_the_home_cache(): void
    {
        $this->get('/')->assertOk()->assertSee('صُنعت في ليبيا.');

        WebsiteSetting::instance()->update(['home_content' => ['hero' => ['line1' => 'نص جديد بعد الحفظ']]]);

        $this->get('/')->assertOk()->assertSee('نص جديد بعد الحفظ');
    }

    public function test_contact_whatsapp_number_drives_every_whatsapp_link(): void
    {
        WebsiteSetting::instance()->update(['home_content' => [
            'contact' => ['whatsapp_number' => '0912345678', 'whatsapp_display' => '091 234 5678'],
        ]]);

        $response = $this->get('/')->assertOk();
        $response->assertSee('https://wa.me/218912345678', false)
            ->assertSee('091 234 5678');

        $this->assertSame('218912345678', $this->config($response->getContent())['wa']);
    }

    public function test_map_cities_are_dynamic_and_inactive_ones_are_hidden(): void
    {
        HomeMapCity::query()->create([
            'name' => 'مدينة جديدة', 'lng' => 15.5, 'lat' => 31.2, 'sort_order' => 500, 'is_active' => true,
        ]);
        HomeMapCity::query()->where('name', 'سبها')->update(['is_active' => false]);
        HomePageService::forget();

        $names = collect($this->config($this->get('/')->getContent())['cities'])->pluck('n');

        $this->assertContains('مدينة جديدة', $names);
        $this->assertNotContains('سبها', $names);
        $this->assertSame('مصراتة', $names->first());
    }

    public function test_homepage_wall_images_replace_the_default_showroom(): void
    {
        WebsiteSetting::instance()->update(['home_content' => [
            'products' => [
                'wall' => [[
                    'image' => HomeContentDefaults::img('p11'),
                    'name' => 'قطعة الجدار المخصصة',
                    'system' => 'us',
                    'type' => 'أكواع',
                    'pipe' => false,
                ]],
            ],
        ]]);

        $products = $this->config($this->get('/')->getContent())['products'];

        $this->assertCount(1, $products);
        $this->assertSame('قطعة الجدار المخصصة', $products[0]['n']);
        $this->assertSame('us', $products[0]['s']);
        $this->assertSame(0, $products[0]['pipe']);
        $this->assertStringContainsString('p11.webp', $products[0]['i']);
    }

    public function test_flagged_catalog_products_still_override_the_homepage_wall(): void
    {
        WebsiteSetting::instance()->update(['home_content' => [
            'products' => [
                'wall' => [[
                    'image' => HomeContentDefaults::img('p11'),
                    'name' => 'من التصميم',
                    'system' => 'eu',
                    'type' => 'أكواع',
                    'pipe' => false,
                ]],
            ],
        ]]);

        Product::factory()->create([
            'show_on_home' => true,
            'home_image' => HomeContentDefaults::img('p00'),
            'system' => 'us',
        ]);

        $products = $this->config($this->get('/')->getContent())['products'];

        $this->assertCount(1, $products);
        $this->assertStringContainsString('p00.webp', $products[0]['i']);
        $this->assertNotSame('من التصميم', $products[0]['n']);
    }

    public function test_flagged_products_replace_the_default_showroom_products(): void
    {
        $product = Product::factory()->create([
            'show_on_home' => true,
            'home_sort' => 1,
            'home_image' => HomeContentDefaults::img('p00'),
            'home_is_pipe' => true,
            'system' => 'us',
        ]);
        Product::factory()->create(['show_on_home' => false, 'home_image' => HomeContentDefaults::img('p01')]);

        $products = $this->config($this->get('/')->getContent())['products'];

        $this->assertCount(1, $products);
        $this->assertSame('us', $products[0]['s']);
        $this->assertSame(1, $products[0]['pipe']);
        $this->assertSame($product->translate('ar')->name, $products[0]['n']);
        $this->assertStringContainsString('p00.webp', $products[0]['i']);
    }

    public function test_hiding_the_last_flagged_product_restores_defaults(): void
    {
        $product = Product::factory()->create(['show_on_home' => true, 'home_image' => HomeContentDefaults::img('p00')]);
        $this->assertCount(1, $this->config($this->get('/')->getContent())['products']);

        $product->update(['show_on_home' => false]);

        $this->assertCount(20, $this->config($this->get('/')->getContent())['products']);
    }

    public function test_login_access_is_visible_with_direct_links_for_every_account_type(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('id="lgMenu"', $html);
        $this->assertStringContainsString('id="login"', $html);
        $this->assertStringContainsString('class="lg-m"', $html);

        foreach ([url('/distributor'), url('/trader')] as $href) {
            $this->assertGreaterThanOrEqual(3, substr_count($html, 'href="'.$href.'"'), $href);
        }

        // The admin panel is never advertised on the public homepage.
        $this->assertStringNotContainsString('href="'.url(\App\Support\AdminPanelPath::url()).'"', $html);
        $this->assertStringNotContainsString('href="'.url('/admin').'"', $html);
        $this->assertStringNotContainsString('دخول الإدارة', $html);

        $this->assertStringContainsString('href="#app"', $html);
    }

    public function test_login_items_are_editable_and_custom_urls_win(): void
    {
        config(['portal.plumber_app_url' => 'https://apps.example.com/plumber']);

        WebsiteSetting::instance()->update(['home_content' => ['login' => [
            'items' => [
                ['kind' => 'admin', 'icon' => 'shield', 'title' => 'مدير النظام', 'text' => 'x', 'button' => 'ادخل', 'url' => ''],
                ['kind' => 'plumber', 'icon' => 'wrench', 'title' => 'سباك', 'text' => 'y', 'button' => '', 'url' => ''],
                ['kind' => 'custom', 'icon' => 'user', 'title' => 'مخزن', 'text' => 'z', 'button' => '', 'url' => 'https://example.com/warehouse'],
            ],
        ]]]);

        $html = $this->get('/')->assertOk()->getContent();

        // A saved admin card (older designs) is dropped, not rendered.
        $this->assertStringNotContainsString('مدير النظام', $html);
        $this->assertStringContainsString('href="https://apps.example.com/plumber" target="_blank"', $html);
        $this->assertStringContainsString('href="https://example.com/warehouse" target="_blank"', $html);
        $this->assertStringNotContainsString('موزع الجملة</b>', $html);
    }

    public function test_bundled_images_resolve_even_when_not_yet_on_the_storage_disk(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $this->assertFileExists(resource_path('home-assets/logo.webp'));
        $this->assertNotNull(\App\Support\HomeImage::url('home/logo.webp'));
        $this->assertNotNull(\App\Support\HomeImage::url('home/p00.webp'));
        $this->assertTrue(\Illuminate\Support\Facades\Storage::disk('public')->exists('home/logo.webp'));
        $this->assertNull(\App\Support\HomeImage::url('home/does-not-exist.webp'));

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('home/logo.webp', $html);
        $this->assertStringContainsString('home/p00.webp', $html);
    }

    public function test_homepage_falls_back_to_defaults_when_live_content_breaks(): void
    {
        // A malformed stored login item used to make the whole homepage 500.
        WebsiteSetting::instance()->update(['home_content' => ['login' => ['items' => ['broken']]]]);

        $this->get('/')
            ->assertOk()
            ->assertSee('صُنعت في ليبيا.', false)
            ->assertSee('دخول الموزع', false);
    }

    public function test_other_public_pages_still_render(): void
    {
        $this->get('/contact')->assertOk();
        $this->get('/terms')->assertOk();
    }

    public function test_admin_page_loads_prefilled_saves_and_resets(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(ManageHomePage::class)
            ->assertSuccessful()
            ->assertFormSet([
                'hero.line1' => 'صُنعت في ليبيا.',
                'contact.whatsapp_number' => '218947007555',
            ])
            ->fillForm(['hero.line1' => 'عنوان معدّل', 'contact.whatsapp_number' => '218911111111'])
            ->call('save')
            ->assertHasNoFormErrors();

        $stored = WebsiteSetting::instance()->home_content;
        $this->assertSame('عنوان معدّل', $stored['hero']['line1']);
        $this->assertTrue(array_is_list($stored['story']['panels']));
        $this->assertTrue(array_is_list($stored['hero']['stats']));

        $this->get('/')->assertSee('عنوان معدّل')->assertSee('https://wa.me/218911111111', false);

        Livewire::actingAs($admin)
            ->test(ManageHomePage::class)
            ->callAction('reset');

        $this->assertNull(WebsiteSetting::instance()->fresh()->home_content);
        $this->get('/')->assertSee('صُنعت في ليبيا.');
    }

    public function test_non_admin_cannot_open_the_home_page_manager(): void
    {
        $plumber = User::factory()->create(['role' => 'plumber', 'is_active' => true, 'is_approved' => true]);

        $this->assertFalse((bool) $this->actingAs($plumber)->get('/admin/home-page-design')->isOk());
    }

    public function test_product_edit_form_exposes_and_saves_home_fields(): void
    {
        $product = Product::factory()->create();

        Livewire::actingAs($this->admin())
            ->test(\App\Filament\Resources\ProductResource\Pages\EditProduct::class, ['record' => $product->getKey()])
            ->assertSuccessful()
            ->fillForm([
                'show_on_home' => true, 'home_sort' => 7, 'home_is_pipe' => true,
                'points_per_unit' => 1, 'point_value_type' => 'fixed', 'point_value_fixed' => 0.05,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $product->refresh();
        $this->assertTrue($product->show_on_home);
        $this->assertTrue($product->home_is_pipe);
        $this->assertSame(7, $product->home_sort);
    }

    public function test_city_resource_lists_records(): void
    {
        Livewire::actingAs($this->admin())
            ->test(ListHomeMapCities::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords(HomeMapCity::query()->orderBy('sort_order')->limit(5)->get(), inOrder: true);
    }

    public function test_vision_and_mission_are_typed_with_sound_controls_and_self_hosted_fonts(): void
    {
        $response = $this->get('/')->assertOk();

        $response->assertSee('data-tw', false)
            ->assertSee('id="twSound"', false)
            ->assertSee('js/home-typewriter.js', false)
            ->assertSee('css/fonts.css', false)
            ->assertSee('css/home-extra.css', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('application/ld+json', false)
            ->assertDontSee('fonts.googleapis.com', false);

        // The mission leaves the card grid and is typed beside the vision.
        $html = $response->getContent();
        $this->assertStringContainsString('class="mani-msg tw"', $html);
        $this->assertStringContainsString('نصنع أنابيب وملحقات بالمعيارين', $html);
        $this->assertSame(2, substr_count($html, '<article class="pil'));
    }

    public function test_vision_without_a_featured_mission_keeps_all_cards(): void
    {
        WebsiteSetting::instance()->update(['home_content' => ['vision' => ['pillars' => [
            ['icon' => 'eye', 'featured' => false, 'title' => 'أ', 'text' => 'نص أ'],
            ['icon' => 'factory', 'featured' => false, 'title' => 'ب', 'text' => 'نص ب'],
        ]]]]);
        HomePageService::forget();

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('mani-msg', $html);
        $this->assertSame(2, substr_count($html, '<article class="pil'));
    }

    public function test_typewriter_assets_exist(): void
    {
        foreach (['js/home-typewriter.js', 'css/fonts.css', 'css/home-extra.css', 'fonts/NotoKufiArabic-arabic.woff2', 'fonts/IBMPlexSansArabic-arabic-400.woff2'] as $file) {
            $this->assertFileExists(public_path($file));
        }
    }
}
