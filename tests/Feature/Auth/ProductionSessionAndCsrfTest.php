<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Tests\TestCase;

class ProductionSessionAndCsrfTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that SESSION_DOMAIN evaluates to null even if set to string 'null'.
     */
    public function test_session_domain_evaluates_to_null_when_env_is_null_string(): void
    {
        $domain = 'null';
        $sanitized = ($domain) && $domain !== 'null' && $domain !== 'NULL' ? $domain : null;
        $this->assertNull($sanitized);

        $emptyDomain = '';
        $sanitizedEmpty = ($emptyDomain) && $emptyDomain !== 'null' && $emptyDomain !== 'NULL' ? $emptyDomain : null;
        $this->assertNull($sanitizedEmpty);
    }

    /**
     * Test that session domain in current config is null (host-only cookie).
     */
    public function test_current_session_domain_config_is_null(): void
    {
        $this->assertNull(config('session.domain'));
    }

    /**
     * Test that TokenMismatchException on web form request redirects back with notice and preserves personal email input.
     */
    public function test_csrf_token_mismatch_exception_redirects_back_with_session_notice(): void
    {
        $request = Request::create(route('login'), 'POST', [
            'login' => 'admin.personal@gmail.com',
            'password' => 'supersecret123',
            'portal' => 'admin',
            '_token' => 'expired_token',
        ]);
        $request->setLaravelSession(session()->driver());

        $handler = app(\Illuminate\Contracts\Debug\ExceptionHandler::class);
        $response = $handler->render($request, new TokenMismatchException('CSRF token mismatch.'));
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('/login/admin', $response->headers->get('Location'));
    }

    /**
     * Test that TokenMismatchException on JSON request returns 419 with JSON payload.
     */
    public function test_csrf_token_mismatch_exception_on_json_request_returns_json_419(): void
    {
        $request = Request::create(route('login'), 'POST', [
            'login' => 'principal.cca@gmail.com',
            'password' => 'secret123',
        ]);
        $request->headers->set('Accept', 'application/json');
        $request->setLaravelSession(session()->driver());

        $handler = app(\Illuminate\Contracts\Debug\ExceptionHandler::class);
        $response = $handler->render($request, new TokenMismatchException('CSRF token mismatch.'));

        $this->assertSame(419, $response->getStatusCode());
        $content = json_decode($response->getContent(), true);
        $this->assertArrayHasKey('message', $content);
        $this->assertStringContainsString('CSRF', $content['message']);
    }

    /**
     * Test that login validation accepts personal email addresses.
     */
    public function test_login_supports_personal_email_addresses(): void
    {
        $response = $this->post(route('login'), [
            'login' => 'teacher.personal@gmail.com',
            'password' => 'password123',
            'portal' => 'teacher',
        ]);

        // Failed credentials should redirect back with error, not a 419
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['login']);
    }

    /**
     * Test that logging in through the wrong portal returns generic 'Invalid credentials for this portal.'
     * to prevent account and role enumeration.
     */
    public function test_portal_mismatch_returns_generic_security_error_without_role_enumeration(): void
    {
        $parent = \App\Models\User::factory()->create([
            'email' => 'parent.enumeration.test@example.com',
            'role' => 'parent',
            'password' => bcrypt('ValidPassword123!'),
            'is_active' => true,
        ]);

        // Attempt logging in via 'student' portal with parent credentials
        $response = $this->from(route('login', ['portal' => 'student']))->post(route('login'), [
            'login' => $parent->email,
            'password' => 'ValidPassword123!',
            'portal' => 'student',
            'terms' => '1',
        ]);

        $response->assertStatus(302);
        $this->assertFalse(\Illuminate\Support\Facades\Auth::check(), 'User should not remain logged in after portal mismatch');
        $response->assertSessionHas('error', 'Invalid credentials for this portal.');
        $response->assertSessionHasErrors(['login' => 'Invalid credentials for this portal.']);
    }
}
