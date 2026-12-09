<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_login_page_is_the_public_homepage(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()->assertSee('Connectez-vous');
    }
}
