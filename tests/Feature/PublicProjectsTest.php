<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicProjectsTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_can_open_an_active_project(): void
    {
        $project = $this->createVisibleProject();

        $this->getJson("/api/projects/{$project->slug}")
            ->assertOk()
            ->assertJsonPath('data.slug', $project->slug);
    }

    public function test_archived_projects_are_hidden(): void
    {
        $project = $this->createVisibleProject(['status' => ProjectStatus::Archived]);

        $this->getJson('/api/projects')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/projects/{$project->slug}")->assertNotFound();
    }

    public function test_inactive_projects_are_hidden_even_by_direct_link(): void
    {
        $project = $this->createVisibleProject(['featured' => false]);

        $this->getJson('/api/projects')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/projects/{$project->slug}")->assertNotFound();
    }

    public function test_projects_with_the_same_order_number_keep_a_fixed_order(): void
    {
        $second = $this->createVisibleProject(['sort_order' => 1]);
        $third = $this->createVisibleProject(['sort_order' => 1]);
        $first = $this->createVisibleProject(['sort_order' => 0]);

        $projectIds = $this->getJson('/api/projects')->assertOk()->json('data.*.id');

        $this->assertSame([$first->id, $second->id, $third->id], $projectIds);
    }

    public function test_a_missing_project_gives_a_plain_message(): void
    {
        $this->getJson('/api/projects/does-not-exist')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Not found.']);
    }
}
