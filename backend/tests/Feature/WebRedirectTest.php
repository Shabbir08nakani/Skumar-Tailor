<?php

namespace Tests\Feature;

use Tests\TestCase;

class WebRedirectTest extends TestCase
{
    public function test_local_browser_routes_redirect_to_the_frontend(): void
    {
        $this->app['env'] = 'local';

        config([
            'app.frontend_url' => 'http://127.0.0.1:5173',
        ]);

        $this->get('/')->assertRedirect('http://127.0.0.1:5173/');
        $this->get('/login')->assertRedirect('http://127.0.0.1:5173/login');
    }

    public function test_unknown_api_routes_are_not_captured_by_the_web_redirect(): void
    {
        $this->postJson('/api/v1/register')->assertNotFound();
    }
}
