<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_redirects_guests_to_login_and_login_screen_renders(): void
    {
        $this->get('/')->assertRedirect('/login');

        $this->get('/login')
            ->assertOk()
            ->assertSee(config('retailnexa.brand.name'))
            ->assertSee('Sign In to Workspace');
    }

    public function test_health_endpoint_responds_ok(): void
    {
        $this->get('/up')->assertOk();
    }
}
