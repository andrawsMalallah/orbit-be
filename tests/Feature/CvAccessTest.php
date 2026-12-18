<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CvAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitors_cannot_change_the_cv(): void
    {
        $this->postJson('/api/admin/cv')->assertUnauthorized();
        $this->deleteJson('/api/admin/cv')->assertUnauthorized();
    }
}
