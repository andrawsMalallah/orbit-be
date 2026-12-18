<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MessageInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_unread_count_follows_read_and_unread_changes(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $message = $this->createMessage();
        $this->createMessage();

        $this->getJson('/api/admin/messages/unread-count')->assertOk()->assertExactJson(['unread_count' => 2]);

        $this->patchJson("/api/admin/messages/{$message->id}", ['is_read' => true])->assertOk();
        $this->getJson('/api/admin/messages/unread-count')->assertJsonPath('unread_count', 1);

        $this->patchJson("/api/admin/messages/{$message->id}", ['is_read' => false])->assertOk();
        $this->getJson('/api/admin/messages/unread-count')->assertJsonPath('unread_count', 2);
    }

    public function test_the_unread_count_requires_a_login(): void
    {
        $this->getJson('/api/admin/messages/unread-count')->assertUnauthorized();
    }

    private function createMessage(): Message
    {
        return Message::query()->create([
            'name' => 'Visitor',
            'email' => 'visitor@example.com',
            'body' => 'Hello',
        ]);
    }
}
