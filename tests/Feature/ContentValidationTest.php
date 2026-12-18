<?php

namespace Tests\Feature;

use App\Enums\PageType;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContentValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Sanctum::actingAs(User::factory()->create());
    }

    #[DataProvider('invalidSlugs')]
    public function test_project_addresses_only_allow_lowercase_letters_numbers_and_hyphens(string $slug): void
    {
        $this->postJson('/api/admin/projects', ['name' => 'Project', 'slug' => $slug, 'status' => 'live'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slug');
    }

    /** @return array<string, array{string}> */
    public static function invalidSlugs(): array
    {
        return [
            'spaces' => ['my project'],
            'uppercase' => ['My-Project'],
            'slash' => ['my/project'],
            'trailing hyphen' => ['my-project-'],
        ];
    }

    public function test_project_links_must_be_web_addresses(): void
    {
        $this->postJson('/api/admin/projects', [
            'name' => 'Project',
            'slug' => 'project',
            'status' => 'live',
            'live_url' => 'ftp://example.com',
            'repo_url' => 'javascript://example.com/%0Aalert(1)',
        ])->assertUnprocessable()->assertJsonValidationErrors(['live_url', 'repo_url']);
    }

    public function test_an_empty_page_title_goes_back_to_its_default(): void
    {
        $page = Page::query()->where('slug', 'about')->sole();

        $this->putJson("/api/admin/pages/{$page->id}", ['title' => 'My story'])->assertJsonPath('data.title', 'My story');
        $this->putJson("/api/admin/pages/{$page->id}", ['title' => ''])->assertJsonPath('data.title', 'About');
    }

    public function test_page_content_keeps_its_shape_and_existing_values(): void
    {
        $page = Page::query()->updateOrCreate(['slug' => 'contact'], [
            'type' => PageType::Contact,
            'title' => 'Contact',
            'content' => ['display_email' => 'me@example.com', 'form_enabled' => true],
        ]);

        $this->putJson("/api/admin/pages/{$page->id}", [
            'content' => ['form_enabled' => false, 'unexpected' => 'value'],
        ])->assertOk();

        $this->assertEquals(
            ['display_email' => 'me@example.com', 'form_enabled' => false],
            $page->fresh()->content,
        );
    }

    public function test_custom_contact_fields_are_saved_in_order_and_can_be_removed(): void
    {
        $page = Page::query()->where('slug', 'contact')->sole();
        $customFields = [
            ['label' => 'Telegram', 'value' => '@example'],
            ['label' => 'Website', 'value' => 'https://example.com'],
        ];

        $this->putJson("/api/admin/pages/{$page->id}", ['content' => ['custom_fields' => $customFields]])->assertOk();
        $this->getJson('/api/pages/contact')->assertJsonPath('data.content.custom_fields', $customFields);

        $this->putJson("/api/admin/pages/{$page->id}", ['content' => ['custom_fields' => []]])->assertOk();
        $this->getJson('/api/pages/contact')->assertJsonPath('data.content.custom_fields', []);
    }

    public function test_custom_contact_fields_need_a_name_and_a_value(): void
    {
        $page = Page::query()->where('slug', 'contact')->sole();

        $this->putJson("/api/admin/pages/{$page->id}", [
            'content' => ['custom_fields' => [['label' => 'Telegram', 'value' => ''], ['label' => '', 'value' => '@example']]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'content.custom_fields.0.value' => 'Enter a value.',
                'content.custom_fields.1.label' => 'Enter a name.',
            ]);
    }

    public function test_there_can_be_ten_custom_contact_fields(): void
    {
        $page = Page::query()->where('slug', 'contact')->sole();
        $elevenFields = array_fill(0, 11, ['label' => 'Telegram', 'value' => '@example']);

        $this->putJson("/api/admin/pages/{$page->id}", ['content' => ['custom_fields' => $elevenFields]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('content.custom_fields');
    }
}
