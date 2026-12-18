<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_seeder_creates_the_admin_settings_and_pages(): void
    {
        $this->seed();

        $admin = User::query()->sole();
        $this->assertSame('admin@gmail.com', $admin->email);
        $this->assertTrue(Hash::check('11111111', $admin->password));
        $this->assertDatabaseCount('site_settings', 4);
        $this->assertSame(['about', 'contact'], Page::query()->orderBy('slug')->pluck('slug')->all());
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_running_the_seeder_again_never_adds_a_second_admin(): void
    {
        $this->seed();
        User::query()->sole()->update(['email' => 'owner@example.com', 'password' => 'a-new-password']);

        $this->seed();

        $admin = User::query()->sole();
        $this->assertSame('owner@example.com', $admin->email);
        $this->assertTrue(Hash::check('a-new-password', $admin->password));
    }

    public function test_running_the_seeder_again_adds_missing_rows_and_keeps_existing_ones(): void
    {
        $this->seed();
        SiteSetting::query()->where('key', 'site_title')->update(['value' => 'My own title']);
        SiteSetting::query()->where('key', 'bio_text')->delete();
        Page::query()->where('slug', 'about')->update(['title' => 'My story', 'is_published' => false]);

        $this->seed();

        $this->assertDatabaseHas('site_settings', ['key' => 'site_title', 'value' => 'My own title']);
        $this->assertDatabaseHas('site_settings', ['key' => 'bio_text', 'value' => null]);
        $this->assertDatabaseHas('pages', ['slug' => 'about', 'title' => 'My story', 'is_published' => false]);
        $this->assertDatabaseCount('site_settings', 4);
        $this->assertDatabaseCount('pages', 2);
    }
}
