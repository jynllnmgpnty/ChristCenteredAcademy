<?php

namespace Tests\Feature;

use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_404_not_found_page_renders_with_custom_template(): void
    {
        $response = $this->get('/this-route-does-not-exist-at-all-' . uniqid());

        $response->assertStatus(404);
        $response->assertSee('Christ-Centered Academy of Lipa City Inc.');
        $response->assertSee('Where Did It Go?');
        $response->assertSee('4');
        $response->assertSee('0');
        $response->assertSee('🔍');
        $response->assertSee('Go Home');
        $response->assertSee('Go Back');
    }

    public function test_400_bad_request_view_renders_correctly(): void
    {
        $view = $this->view('errors.400');

        $view->assertSee('Oops! Bad Request');
        $view->assertSee('🤔');
        $view->assertSee('Check what you typed, then try once more.');
    }

    public function test_401_authorization_required_view_renders_correctly(): void
    {
        $view = $this->view('errors.401');

        $view->assertSee('Magic Key Needed!');
        $view->assertSee('🔑');
        $view->assertSee('Log In');
    }

    public function test_403_forbidden_view_renders_correctly(): void
    {
        $view = $this->view('errors.403');

        $view->assertSee('Stop! Grown-Ups Only');
        $view->assertSee('✋');
        $view->assertSee('Go Home');
    }

    public function test_500_internal_server_error_view_renders_correctly(): void
    {
        $view = $this->view('errors.500');

        $view->assertSee('Uh-oh! Our Computer Is Tired');
        $view->assertSee('🛠️');
        $view->assertSee('Try Again');
    }

    public function test_419_session_expired_view_renders_correctly(): void
    {
        $view = $this->view('errors.419');

        $view->assertSee('Session Expired!');
        $view->assertSee('⌛');
    }

    public function test_429_too_many_requests_view_renders_correctly(): void
    {
        $view = $this->view('errors.429');

        $view->assertSee('Hold Your Horses!');
        $view->assertSee('🚦');
        $view->assertSee('4');
        $view->assertSee('2');
        $view->assertSee('9');
        $view->assertSee('Try Again');
        $view->assertSee('Go Home');
        $view->assertSee('Christ-Centered Academy of Lipa City Inc.');
    }

    public function test_429_too_many_requests_http_pipeline_renders_custom_template(): void
    {
        // IP specifically chosen for this test to isolate rate-limiter state
        $testIp = '198.51.100.' . rand(10, 200);

        for ($i = 0; $i < 2; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $testIp])
                ->post('/contact', [
                    'name' => 'Test User',
                    'email' => 'test@example.com',
                    'subject' => 'Test',
                    'message' => 'Hello',
                ]);
        }

        // 3rd attempt exceeds throttle:contact limit (2/min) and returns 429
        $response = $this->withServerVariables(['REMOTE_ADDR' => $testIp])
            ->post('/contact', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'subject' => 'Test',
                'message' => 'Hello again',
            ]);

        $response->assertStatus(429);
        $response->assertSee('Hold Your Horses!');
        $response->assertSee('🚦');
        $response->assertSee('Try Again');
        $response->assertSee('Go Home');
        $response->assertSee('Christ-Centered Academy of Lipa City Inc.');
    }

    public function test_503_service_unavailable_view_renders_correctly(): void
    {
        $view = $this->view('errors.503');

        $view->assertSee('Under Maintenance!');
        $view->assertSee('🚧');
    }
}
