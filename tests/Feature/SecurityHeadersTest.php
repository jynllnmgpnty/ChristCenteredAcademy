<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that enterprise security headers are attached to responses.
     */
    public function test_security_headers_are_attached_to_web_responses(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->assertHeader('Content-Security-Policy');
        $this->assertFalse($response->headers->has('X-Powered-By'));
    }

    /**
     * Test that CmsController rejects SVG uploads to prevent Stored XSS.
     */
    public function test_cms_controller_rejects_svg_uploads(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'admin_permissions' => ['*'],
            'is_active' => true,
        ]);

        $svgFile = UploadedFile::fake()->create('malicious.svg', 100, 'image/svg+xml');

        $response = $this->actingAs($admin)
            ->put(route('admin.cms.update'), [
                'content' => ['home.hero_title' => 'Test Title'],
                'images' => [
                    'home.hero_bg' => $svgFile,
                ],
            ]);

        $response->assertSessionHasErrors('images.home.hero_bg');
    }

    /**
     * Test that password reset endpoint enforces rate limiting.
     */
    public function test_password_reset_is_rate_limited(): void
    {
        // 5 attempts allowed per minute under hardened rate limiter
        for ($i = 0; $i < 5; $i++) {
            $this->post('/reset-password', [
                'token' => 'invalid-token',
                'email' => 'test@example.com',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ]);
        }

        // 6th attempt should be blocked by throttle (429 Too Many Requests)
        $response = $this->post('/reset-password', [
            'token' => 'invalid-token',
            'email' => 'test@example.com',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $response->assertStatus(429);
    }
}
