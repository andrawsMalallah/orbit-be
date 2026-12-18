<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ErrorResponsesTest extends TestCase
{
    public function test_server_errors_do_not_reveal_details(): void
    {
        config(['app.debug' => false]);
        Route::get('/api/broken', fn () => throw new RuntimeException('secret database detail'));

        $this->getJson('/api/broken')
            ->assertInternalServerError()
            ->assertExactJson(['message' => 'Something went wrong on the server. Please try again.']);
    }

    public function test_unknown_addresses_give_a_plain_message(): void
    {
        $this->getJson('/api/unknown')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Not found.']);
    }
}
