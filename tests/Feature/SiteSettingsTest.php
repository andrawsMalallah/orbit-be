<?php

namespace Tests\Feature;

use App\Enums\PageType;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const string ADMIN_URL = '/api/admin/site-settings';

    public function test_visitors_cannot_read_or_change_the_dashboard_settings(): void
    {
        $this->getJson(self::ADMIN_URL)->assertUnauthorized();
        $this->putJson(self::ADMIN_URL, ['site_title' => 'Mine now'])->assertUnauthorized();
    }

    public function test_saving_one_section_keeps_the_others(): void
    {
        $this->actAsAdmin();

        $this->putJson(self::ADMIN_URL, ['site_title' => 'My site'])->assertOk();
        $this->putJson(self::ADMIN_URL, ['show_availability' => true, 'availability_text' => 'Open to work'])->assertOk();

        $this->getJson('/api/site-settings')
            ->assertJsonPath('data.site_title', 'My site')
            ->assertJsonPath('data.show_availability', true)
            ->assertJsonPath('data.availability_text', 'Open to work');
    }

    /** The site tells them apart: an emptied label is hidden, an unchanged one shows its default. */
    public function test_an_emptied_text_is_different_from_one_that_was_never_changed(): void
    {
        $this->actAsAdmin();

        $this->putJson(self::ADMIN_URL, ['projects_label' => ''])->assertOk();

        $settings = $this->getJson('/api/site-settings')->json('data');
        $this->assertArrayHasKey('projects_label', $settings);
        $this->assertNull($settings['projects_label']);
        $this->assertArrayNotHasKey('hero_label', $settings);
    }

    public function test_one_wrong_value_saves_nothing(): void
    {
        $this->actAsAdmin();

        $this->putJson(self::ADMIN_URL, ['site_title' => 'My site', 'projects_heading' => str_repeat('a', 101)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('projects_heading');

        $this->getJson('/api/site-settings')->assertJsonMissingPath('data.site_title');
    }

    public function test_unknown_settings_are_dropped(): void
    {
        $this->actAsAdmin();

        $this->putJson(self::ADMIN_URL, ['custom_script' => '<script>'])->assertOk();

        $this->assertDatabaseCount('site_settings', 0);
    }

    public function test_the_menu_holds_every_page_exactly_once(): void
    {
        $this->actAsAdmin();
        $menu = [
            ['page' => 'contact', 'label' => 'Say hello'],
            ['page' => 'projects', 'label' => null],
            ['page' => 'about', 'label' => 'Me'],
        ];

        $this->putJson(self::ADMIN_URL, ['menu' => $menu])->assertOk();
        $this->getJson('/api/site-settings')->assertJsonPath('data.menu', $menu);

        $this->putJson(self::ADMIN_URL, ['menu' => array_slice($menu, 0, 2)])->assertJsonValidationErrors('menu');
        $this->putJson(self::ADMIN_URL, ['menu' => [$menu[0], $menu[0], $menu[1]]])
            ->assertJsonValidationErrors('menu.0.page');
    }

    public function test_visitors_get_only_visible_social_links_in_order(): void
    {
        $this->actAsAdmin();

        $this->putJson(self::ADMIN_URL, ['social_links' => [
            ['label' => 'Blog', 'url' => 'https://example.com', 'is_visible' => true],
            ['label' => 'Secret', 'url' => 'https://example.com/secret', 'is_visible' => false],
            ['label' => 'GitHub', 'url' => 'https://github.com/example', 'is_visible' => true],
        ]])->assertOk()->assertJsonCount(3, 'data.social_links');

        $this->getJson('/api/site-settings')->assertJsonPath('data.social_links', [
            ['label' => 'Blog', 'url' => 'https://example.com'],
            ['label' => 'GitHub', 'url' => 'https://github.com/example'],
        ]);

        $this->putJson(self::ADMIN_URL, ['social_links' => []])->assertOk();
        $this->getJson('/api/site-settings')->assertJsonPath('data.social_links', []);
    }

    public function test_social_links_need_a_name_and_a_web_address(): void
    {
        $this->actAsAdmin();

        $this->putJson(self::ADMIN_URL, ['social_links' => [
            ['label' => '', 'url' => 'javascript:alert(1)', 'is_visible' => true],
        ]])->assertUnprocessable()->assertJsonValidationErrors(['social_links.0.label', 'social_links.0.url']);
    }

    public function test_visitors_get_only_visible_skills_in_order(): void
    {
        $this->actAsAdmin();

        $this->putJson(self::ADMIN_URL, ['skills' => [
            ['label' => 'Vue', 'is_visible' => true],
            ['label' => 'Still learning', 'is_visible' => false],
            ['label' => 'Laravel', 'is_visible' => true],
        ]])->assertOk()->assertJsonCount(3, 'data.skills');

        $this->getJson('/api/site-settings')->assertJsonPath('data.skills', [
            ['label' => 'Vue'],
            ['label' => 'Laravel'],
        ]);

        $this->putJson(self::ADMIN_URL, ['skills' => []])->assertOk();
        $this->getJson('/api/site-settings')->assertJsonPath('data.skills', []);
    }

    public function test_a_skill_needs_a_name(): void
    {
        $this->actAsAdmin();

        $this->putJson(self::ADMIN_URL, ['skills' => [['label' => '', 'is_visible' => true]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('skills.0.label');
    }

    public function test_the_skills_section_can_be_switched_off(): void
    {
        $this->actAsAdmin();
        $aboutPage = Page::query()->create(['slug' => 'about', 'type' => PageType::About, 'title' => 'About']);

        $this->putJson("/api/admin/pages/{$aboutPage->id}", [
            'content' => ['show_skills' => false, 'skills_label' => 'Tools'],
        ])->assertOk();

        $this->getJson('/api/pages/about')
            ->assertJsonPath('data.content.show_skills', false)
            ->assertJsonPath('data.content.skills_label', 'Tools');
    }

    public function test_the_migration_keeps_existing_links_and_hides_hidden_text(): void
    {
        $migration = require database_path('migrations/2026_12_17_120000_move_social_links_into_one_setting.php');
        $migration->down();
        DB::table('site_settings')->insert([
            ['key' => 'social_github', 'value' => 'https://github.com/example', 'is_visible' => true],
            ['key' => 'social_linkedin', 'value' => null, 'is_visible' => true],
            ['key' => 'social_twitter', 'value' => 'https://x.com/example', 'is_visible' => false],
            ['key' => 'bio_text', 'value' => 'Hidden text', 'is_visible' => false],
        ]);

        $migration->up();

        $this->actAsAdmin();
        $this->getJson(self::ADMIN_URL)->assertExactJson(['data' => [
            'bio_text' => null,
            'social_links' => [
                ['label' => 'GitHub', 'url' => 'https://github.com/example', 'is_visible' => true],
                ['label' => 'Twitter', 'url' => 'https://x.com/example', 'is_visible' => false],
            ],
            'cv_url' => null,
        ]]);
    }

    private function actAsAdmin(): void
    {
        Sanctum::actingAs(User::factory()->create());
    }
}
