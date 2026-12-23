<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeRedirectTest extends TestCase
{
    public function test_the_home_address_redirects_to_the_first_frontend_address(): void
    {
        config(['app.frontend_url' => 'https://orbit.example/, http://localhost:4173']);

        $this->get('/')->assertRedirect('https://orbit.example');
    }
}
