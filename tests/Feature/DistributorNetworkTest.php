<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Country;
use App\Models\User;
use App\Services\HomePageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistributorNetworkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        HomePageService::forget();
    }

    protected function distributor(array $attrs = []): User
    {
        return User::factory()->create($attrs + [
            'role' => 'wholesale_distributor',
            'is_approved' => true,
            'is_active' => true,
            'is_central_warehouse' => false,
        ]);
    }

    protected function city(string $ar): City
    {
        $country = Country::query()->firstOrCreate(['name_en' => 'Libya'], ['name_ar' => 'ليبيا']);

        return City::query()->create(['country_id' => $country->id, 'name_en' => $ar, 'name_ar' => $ar]);
    }

    public function test_page_renders_approved_distributors_with_city_logo_and_contacts(): void
    {
        $misrata = $this->city('مصراتة');
        $this->distributor([
            'name' => 'أحمد',
            'brand_name' => 'MG مصراتة',
            'brand_logo' => 'brand-logos/x.png',
            'city_id' => $misrata->id,
            'phone' => '0912001003',
            'short_description' => 'موزع جملة في قلب مصراتة',
            'is_featured_wholesaler' => true,
            'latitude' => 32.37,
            'longitude' => 15.09,
        ]);

        $this->get('/distributors')
            ->assertOk()
            ->assertSee('شبكة موزعي MG', false)
            ->assertSee('MG مصراتة', false)
            ->assertSee('موزع جملة في قلب مصراتة', false)
            ->assertSee('تاجر جملة معتمد', false)
            ->assertSee('موزع مميز', false)
            ->assertSee('brand-logos/x.png', false)
            ->assertSee('https://wa.me/218912001003', false)
            ->assertSee('tel:0912001003', false)
            ->assertSee('openstreetmap.org', false)
            ->assertSee('data-city="مصراتة"', false)
            ->assertSee('id="dq"', false)
            ->assertSee('rel="canonical" href="'.route('distributors').'"', false);
    }

    public function test_only_public_approved_active_non_warehouse_distributors_are_listed(): void
    {
        $this->distributor(['brand_name' => 'ظاهر']);
        $this->distributor(['brand_name' => 'غير معتمد', 'is_approved' => false]);
        $this->distributor(['brand_name' => 'موقوف', 'is_active' => false]);
        $this->distributor(['brand_name' => 'مخفي', 'show_on_website' => false]);
        $this->distributor(['brand_name' => 'المخزن المركزي', 'is_central_warehouse' => true]);
        User::factory()->create(['role' => 'retail_trader', 'brand_name' => 'تاجر تجزئة', 'is_approved' => true, 'is_active' => true]);

        $this->get('/distributors')
            ->assertOk()
            ->assertSee('ظاهر', false)
            ->assertDontSee('غير معتمد', false)
            ->assertDontSee('موقوف', false)
            ->assertDontSee('مخفي', false)
            ->assertDontSee('المخزن المركزي', false)
            ->assertDontSee('تاجر تجزئة', false);
    }

    public function test_page_has_a_friendly_empty_state_without_distributors(): void
    {
        $this->get('/distributors')
            ->assertOk()
            ->assertSee('نعمل على إضافة موزعين جدد', false)
            ->assertDontSee('id="dq"', false);
    }

    public function test_homepage_shows_the_distributor_section_only_when_there_are_distributors(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="distributors"', false);

        $this->distributor(['brand_name' => 'MG طرابلس', 'city_id' => $this->city('طرابلس')->id]);

        $this->get('/')
            ->assertOk()
            ->assertSee('id="distributors"', false)
            ->assertSee('MG طرابلس', false)
            ->assertSee('أقرب موزع معتمد لك، في مدينتك.', false)
            ->assertSee('css/distributors.css', false)
            ->assertSee('js/distributors.js', false)
            ->assertSee(route('distributors'), false);
    }

    public function test_nav_links_to_the_distributors_page_when_the_section_is_empty(): void
    {
        $this->get('/')->assertOk()->assertSee('href="'.route('distributors').'"', false);
    }

    public function test_city_chips_carry_counts(): void
    {
        $tripoli = $this->city('طرابلس');
        $this->distributor(['city_id' => $tripoli->id]);
        $this->distributor(['city_id' => $tripoli->id]);
        $this->distributor(['city_id' => $this->city('زليتن')->id]);

        $html = $this->get('/distributors')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/data-city="طرابلس"[^>]*>طرابلس<em class="ltr">2<\/em>/u', $html);
        $this->assertMatchesRegularExpression('/data-city="زليتن"[^>]*>زليتن<em class="ltr">1<\/em>/u', $html);
        $this->assertMatchesRegularExpression('/data-city=""[^>]*>كل المدن<em class="ltr">3<\/em>/u', $html);
    }

    public function test_page_survives_a_broken_stored_design(): void
    {
        \App\Models\WebsiteSetting::instance()->update(['home_content' => ['login' => ['items' => ['broken']]]]);

        $this->get('/distributors')->assertOk()->assertSee('شبكة موزعي MG', false);
    }
}
