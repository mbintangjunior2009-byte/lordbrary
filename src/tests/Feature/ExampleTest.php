<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_a_successful_response()
    {
        // The root URL redirects unauthenticated visitors to /login.
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }
}
