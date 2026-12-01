<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TurnstileVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Explicitly enable Turnstile enforcement during these tests
        config([
            'services.turnstile.testing_enabled' => true,
            'services.turnstile.secret_key' => '1x0000000000000000000000000000000AA',
            'services.turnstile.site_key' => '1x00000000000000000000AA',
        ]);
    }

    /**
     * Test missing turnstile response token fails validation.
     */
    public function test_missing_turnstile_token_returns_validation_error(): void
    {
        $response = $this->post('/login', [
            'login' => 'admin@example.com',
            'password' => 'Secret123!',
        ]);

        $response->assertSessionHasErrors('cf-turnstile-response');
    }

    /**
     * Test failed turnstile response (Cloudflare success=false) returns validation error.
     */
    public function test_turnstile_verification_failure_returns_validation_error(): void
    {
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => false,
                'error-codes' => ['invalid-input-response'],
            ], 200),
        ]);

        $response = $this->post('/login', [
            'login' => 'admin@example.com',
            'password' => 'Secret123!',
            'cf-turnstile-response' => 'invalid-token-here',
        ]);

        $response->assertSessionHasErrors([
            'cf-turnstile-response' => 'Human verification failed. Please try again.',
        ]);
    }

    /**
     * Test HTTP error / network timeout to Cloudflare fails closed.
     */
    public function test_turnstile_network_failure_fails_closed(): void
    {
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(null, 500),
        ]);

        $response = $this->post('/contact', [
            'name' => 'Maria Santos',
            'email' => 'maria@example.com',
            'subject' => 'Enrollment Inquiry',
            'message' => 'Hello CCA admissions!',
            'cf-turnstile-response' => 'token-timeout',
        ]);

        $response->assertSessionHasErrors([
            'cf-turnstile-response' => 'Human verification failed. Please try again.',
        ]);

        $this->assertDatabaseMissing('contacts', ['email' => 'maria@example.com']);
    }

    /**
     * Test successful turnstile verification allows contact submission.
     */
    public function test_successful_turnstile_allows_contact_submission(): void
    {
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
                'challenge_ts' => now()->toIso8601String(),
                'hostname' => 'localhost',
            ], 200),
        ]);

        $response = $this->post('/contact', [
            'name' => 'Juan Dela Cruz',
            'email' => 'juan@example.com',
            'subject' => 'General Inquiry',
            'message' => 'Inquiring about school enrollment requirements.',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('contacts', [
            'email' => 'juan@example.com',
            'name' => 'Juan Dela Cruz',
        ]);
    }

    /**
     * Test successful turnstile verification allows login attempt.
     */
    public function test_successful_turnstile_allows_login_attempt(): void
    {
        $user = User::factory()->create([
            'email' => 'teacher@example.com',
            'password' => Hash::make('TeacherPass123!'),
            'role' => 'teacher',
            'is_active' => true,
        ]);

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => true,
            ], 200),
        ]);

        $response = $this->post('/login', [
            'login' => 'teacher@example.com',
            'password' => 'TeacherPass123!',
            'portal' => 'teacher',
            'cf-turnstile-response' => 'valid-turnstile-token',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    /**
     * Test forgot password form requires valid turnstile token.
     */
    public function test_forgot_password_requires_valid_turnstile_token(): void
    {
        // Missing token
        $response = $this->post('/forgot-password', [
            'identifier' => 'student@example.com',
        ]);
        $response->assertSessionHasErrors('cf-turnstile-response');

        // Invalid token with Cloudflare failure
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
                'success' => false,
            ], 200),
        ]);

        $response = $this->post('/forgot-password', [
            'identifier' => 'student@example.com',
            'cf-turnstile-response' => 'bad-token',
        ]);
        $response->assertSessionHasErrors([
            'cf-turnstile-response' => 'Human verification failed. Please try again.',
        ]);
    }

    /**
     * Test reset password form requires valid turnstile token.
     */
    public function test_reset_password_requires_valid_turnstile_token(): void
    {
        $response = $this->post('/reset-password', [
            'token' => 'sample-token',
            'email' => 'student@example.com',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertSessionHasErrors('cf-turnstile-response');
    }
}
