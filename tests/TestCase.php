<?php

namespace Tests;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    /**
     * A project visitors can see, unless the values say otherwise.
     *
     * @param  array<string, mixed>  $values
     */
    protected function createVisibleProject(array $values = []): Project
    {
        return Project::query()->create([
            'name' => 'Test project',
            'slug' => 'test-'.Str::lower(Str::random(10)),
            'status' => ProjectStatus::Live,
            'featured' => true,
            'sort_order' => 0,
            ...$values,
        ]);
    }
}
