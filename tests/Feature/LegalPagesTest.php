<?php

namespace Tests\Feature;

use App\Models\Privacy;
use App\Support\LegalContentDefaults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_page_renders_full_policy_and_account_deletion_when_db_empty(): void
    {
        $this->assertNull(Privacy::query()->first());

        $this->get('/privacy')
            ->assertOk()
            ->assertSee('سياسة الخصوصية', false)
            ->assertSee('حذف الحساب والبيانات', false)
            ->assertSee('id="account-deletion"', false)
            ->assertSee('info@mg-plastic.ly', false)
            ->assertDontSee('المحتوى غير متوفر حالياً', false)
            ->assertDontSee('الخصوصية بالعربية...', false);
    }

    public function test_policy_and_terms_pages_render_real_terms(): void
    {
        foreach (['/policy', '/terms'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('الشروط', false)
                ->assertSee('mg-plastic.com', false)
                ->assertSee('/privacy', false)
                ->assertDontSee('المحتوى غير متوفر حالياً', false);
        }
    }

    public function test_privacy_api_falls_back_to_defaults(): void
    {
        $this->getJson('/api/v1/privacy', ['Accept-Language' => 'en'])
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.title', 'Privacy Policy')
            ->assertJsonFragment(['accepted_language' => 'en']);

        $content = $this->getJson('/api/v1/privacy', ['Accept-Language' => 'en'])->json('data.content');
        $this->assertIsString($content);
        $this->assertStringContainsString('Account and data deletion', $content);
        $this->assertGreaterThan(500, strlen($content));
    }

    public function test_seeded_privacy_is_served_from_database(): void
    {
        $this->seed(\Database\Seeders\PrivacySeeder::class);

        $privacy = Privacy::with('translations')->first();
        $this->assertNotNull($privacy);
        $this->assertTrue(LegalContentDefaults::isUsable(optional($privacy->translate('ar'))->content));

        $this->get('/privacy')
            ->assertOk()
            ->assertSee('حذف الحساب والبيانات', false);
    }
}
