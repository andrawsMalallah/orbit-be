<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordLink;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const string SAME_ANSWER = 'If that email belongs to the admin, a link to choose a new password is on its way.';

    public function test_the_admin_gets_a_reset_link(): void
    {
        Notification::fake();
        $admin = User::factory()->create();

        $this->postJson('/api/admin/forgot-password', ['email' => $admin->email])
            ->assertOk()
            ->assertJsonPath('message', self::SAME_ANSWER);

        Notification::assertSentTo($admin, ResetPassword::class);
    }

    public function test_an_unknown_email_gets_the_same_answer_and_no_email(): void
    {
        Notification::fake();
        User::factory()->create();

        $this->postJson('/api/admin/forgot-password', ['email' => 'stranger@example.com'])
            ->assertOk()
            ->assertJsonPath('message', self::SAME_ANSWER);

        Notification::assertNothingSent();
    }

    public function test_the_link_points_to_the_dashboard_reset_page(): void
    {
        config(['app.frontend_url' => 'https://orbit.example, http://localhost:4173']);
        $admin = User::factory()->create(['email' => 'owner@example.com']);

        $mail = (new ResetPassword('the-token'))->toMail($admin);

        $this->assertInstanceOf(ResetPasswordLink::class, $mail);
        $this->assertTrue($mail->hasTo('owner@example.com'));
        $this->assertSame(
            'https://orbit.example/dashboard/reset-password?token=the-token&email=owner%40example.com',
            $mail->resetUrl,
        );
        $this->assertSame(60, $mail->minutesValid);
    }

    public function test_a_brevo_failure_gets_the_same_answer(): void
    {
        config(['mail.default' => 'brevo', 'services.brevo.key' => 'test-brevo-key']);
        Http::fake(['api.brevo.com/*' => Http::response(['message' => 'Key not found'], 401)]);
        $admin = User::factory()->create();

        $this->postJson('/api/admin/forgot-password', ['email' => $admin->email])
            ->assertOk()
            ->assertJsonPath('message', self::SAME_ANSWER);
    }

    public function test_a_valid_link_changes_the_password_and_logs_out_every_device(): void
    {
        $admin = User::factory()->create();
        $admin->createToken('laptop');
        $admin->createToken('phone');
        $token = Password::createToken($admin);

        $this->postJson('/api/admin/reset-password', $this->resetValues($admin, $token))->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->postJson('/api/admin/login', ['email' => $admin->email, 'password' => 'a-new-long-password'])->assertOk();
    }

    public function test_a_link_works_only_once(): void
    {
        $admin = User::factory()->create();
        $token = Password::createToken($admin);

        $this->postJson('/api/admin/reset-password', $this->resetValues($admin, $token))->assertOk();

        $this->postJson('/api/admin/reset-password', $this->resetValues($admin, $token, 'another-long-password'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_a_link_expires_after_sixty_minutes(): void
    {
        $admin = User::factory()->create();
        $token = Password::createToken($admin);

        $this->travel(61)->minutes();

        $this->postJson('/api/admin/reset-password', $this->resetValues($admin, $token))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
        $this->postJson('/api/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertOk();
    }

    public function test_a_made_up_link_is_refused(): void
    {
        $admin = User::factory()->create();

        $this->postJson('/api/admin/reset-password', $this->resetValues($admin, 'made-up-token'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_the_new_password_must_be_confirmed(): void
    {
        $admin = User::factory()->create();
        $values = [...$this->resetValues($admin, Password::createToken($admin)), 'password_confirmation' => 'different'];

        $this->postJson('/api/admin/reset-password', $values)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_link_requests_are_limited_per_visitor(): void
    {
        Notification::fake();

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $this->postJson('/api/admin/forgot-password', ['email' => "person{$attempt}@example.com"])->assertOk();
        }

        $this->postJson('/api/admin/forgot-password', ['email' => 'person4@example.com'])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }

    /** @return array<string, string> */
    private function resetValues(User $admin, string $token, string $newPassword = 'a-new-long-password'): array
    {
        return [
            'token' => $token,
            'email' => $admin->email,
            'password' => $newPassword,
            'password_confirmation' => $newPassword,
        ];
    }
}
