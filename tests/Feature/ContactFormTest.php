<?php

namespace Tests\Feature;

use App\Enums\PageType;
use App\Mail\NewContactMessage;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Page::query()->updateOrCreate(['slug' => 'contact'], [
            'type' => PageType::Contact,
            'title' => 'Contact',
            'content' => ['form_enabled' => true],
            'is_published' => true,
        ]);
    }

    public function test_a_visitor_can_send_a_message(): void
    {
        $this->postJson('/api/contact', $this->validMessage())->assertCreated();

        $this->assertDatabaseHas('messages', ['email' => 'visitor@example.com', 'is_read' => false]);
    }

    public function test_email_is_required(): void
    {
        $this->postJson('/api/contact', $this->validMessage(['email' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_very_long_messages_are_refused(): void
    {
        $this->postJson('/api/contact', $this->validMessage(['body' => str_repeat('a', 5001)]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');
    }

    public function test_a_filled_spam_trap_looks_successful_but_saves_nothing(): void
    {
        $realResponse = $this->postJson('/api/contact', $this->validMessage())->assertCreated();
        $spamResponse = $this->postJson('/api/contact', $this->validMessage(['website' => 'https://spam.example']))
            ->assertCreated();

        $this->assertSame($realResponse->json(), $spamResponse->json());
        $this->assertDatabaseCount('messages', 1);
    }

    public function test_messages_are_refused_when_the_form_is_switched_off(): void
    {
        Page::query()->where('slug', 'contact')->update(['content' => ['form_enabled' => false]]);

        $this->postJson('/api/contact', $this->validMessage())
            ->assertForbidden()
            ->assertJsonPath('message', 'The contact form is switched off at the moment.');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_messages_are_refused_when_the_contact_page_is_hidden(): void
    {
        Page::query()->where('slug', 'contact')->update(['is_published' => false]);

        $this->postJson('/api/contact', $this->validMessage())->assertForbidden();
    }

    public function test_the_owner_gets_an_email_they_can_reply_to(): void
    {
        Mail::fake();
        $owner = User::factory()->create(['email' => 'owner@example.com']);

        $this->postJson('/api/contact', $this->validMessage())->assertCreated();

        Mail::assertSent(NewContactMessage::class, function (NewContactMessage $mail) use ($owner): bool {
            return $mail->hasTo($owner->email) && $mail->hasReplyTo('visitor@example.com');
        });
    }

    public function test_spam_sends_no_email(): void
    {
        Mail::fake();
        User::factory()->create();

        $this->postJson('/api/contact', $this->validMessage(['website' => 'https://spam.example']))->assertCreated();

        Mail::assertNothingSent();
    }

    public function test_the_email_goes_through_brevo_with_the_key(): void
    {
        $this->useBrevo();
        Http::fake(['api.brevo.com/*' => Http::response(['messageId' => 'test'], 201)]);
        User::factory()->create(['email' => 'owner@example.com']);

        $this->postJson('/api/contact', $this->validMessage())->assertCreated();

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'test-brevo-key')
                && $request['to'][0]['email'] === 'owner@example.com'
                && $request['replyTo']['email'] === 'visitor@example.com'
                && str_contains($request['htmlContent'], 'I like your work.');
        });
    }

    public function test_a_brevo_failure_still_saves_the_message_and_answers_success(): void
    {
        $this->useBrevo();
        Http::fake(['api.brevo.com/*' => Http::response(['message' => 'Key not found'], 401)]);
        User::factory()->create();

        $this->postJson('/api/contact', $this->validMessage())
            ->assertCreated()
            ->assertJsonPath('message', 'Message sent successfully.');

        $this->assertDatabaseCount('messages', 1);
    }

    public function test_visitor_text_is_escaped_in_the_email(): void
    {
        Mail::fake();
        User::factory()->create();

        $this->postJson('/api/contact', $this->validMessage(['body' => '<script>alert(1)</script>']))->assertCreated();

        Mail::assertSent(NewContactMessage::class, function (NewContactMessage $mail): bool {
            $html = $mail->render();

            return ! str_contains($html, '<script>') && str_contains($html, '&lt;script&gt;');
        });
    }

    private function useBrevo(): void
    {
        config(['mail.default' => 'brevo', 'services.brevo.key' => 'test-brevo-key']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validMessage(array $overrides = []): array
    {
        return [
            'name' => 'Visitor',
            'email' => 'visitor@example.com',
            'subject' => 'Hello',
            'body' => 'I like your work.',
            ...$overrides,
        ];
    }
}
