<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_log_in_with_correct_credentials(): void
    {
        $admin = User::factory()->create();

        $this->postJson('/api/admin/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        $admin = User::factory()->create();

        $this->postJson('/api/admin/login', ['email' => $admin->email, 'password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_admin_endpoints_require_a_login(): void
    {
        $this->getJson('/api/admin/projects')->assertUnauthorized();
        $this->getJson('/api/admin/messages')->assertUnauthorized();
        $this->postJson('/api/admin/projects')->assertUnauthorized();
    }

    public function test_logging_out_ends_the_login(): void
    {
        $token = User::factory()->create()->createToken('admin-token')->plainTextToken;

        $this->withToken($token)->postJson('/api/admin/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_logins_expire_after_seven_days(): void
    {
        $token = User::factory()->create()->createToken('admin-token')->plainTextToken;

        $this->travel(7)->days();
        $this->travel(-1)->minutes();
        $this->withToken($token)->getJson('/api/admin/projects')->assertOk();

        $this->travel(2)->minutes();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/admin/projects')->assertUnauthorized();
    }

    public function test_changing_the_password_logs_out_every_device(): void
    {
        $admin = User::factory()->create();
        $admin->createToken('other-device');
        $token = $admin->createToken('admin-token')->plainTextToken;

        $this->withToken($token)->putJson('/api/admin/profile', [
            'current_password' => 'password',
            'password' => 'a-new-long-password',
            'password_confirmation' => 'a-new-long-password',
        ])->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->postJson('/api/admin/login', ['email' => $admin->email, 'password' => 'a-new-long-password'])->assertOk();
    }

    public function test_changing_only_the_name_keeps_the_login(): void
    {
        $admin = User::factory()->create();
        $token = $admin->createToken('admin-token')->plainTextToken;

        $this->withToken($token)->putJson('/api/admin/profile', ['name' => 'New name'])->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_attempts_are_limited_per_visitor(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/admin/login', ['email' => "person{$attempt}@example.com", 'password' => 'wrong'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/admin/login', ['email' => 'person6@example.com', 'password' => 'wrong'])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }

    public function test_login_attempts_are_limited_per_email_across_visitors(): void
    {
        config(['orbit.client_ip_header' => 'CF-Connecting-IP']);

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->withHeader('CF-Connecting-IP', "203.0.113.{$attempt}")
                ->postJson('/api/admin/login', ['email' => 'admin@example.com', 'password' => 'wrong'])
                ->assertUnprocessable();
        }

        $this->withHeader('CF-Connecting-IP', '203.0.113.99')
            ->postJson('/api/admin/login', ['email' => 'ADMIN@example.com', 'password' => 'wrong'])
            ->assertTooManyRequests();
    }

    public function test_a_forged_forwarding_header_does_not_avoid_the_limit(): void
    {
        config(['orbit.client_ip_header' => 'CF-Connecting-IP']);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->withHeaders(['CF-Connecting-IP' => '203.0.113.5', 'X-Forwarded-For' => "198.51.100.{$attempt}"])
                ->postJson('/api/admin/login', ['email' => "person{$attempt}@example.com", 'password' => 'wrong'])
                ->assertUnprocessable();
        }

        $this->withHeaders(['CF-Connecting-IP' => '203.0.113.5', 'X-Forwarded-For' => '198.51.100.99'])
            ->postJson('/api/admin/login', ['email' => 'person6@example.com', 'password' => 'wrong'])
            ->assertTooManyRequests();
    }

    public function test_login_does_not_depend_on_the_default_cache(): void
    {
        config(['cache.default' => 'a-store-that-does-not-exist']);
        $admin = User::factory()->create();

        $this->postJson('/api/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertOk();
    }
}
