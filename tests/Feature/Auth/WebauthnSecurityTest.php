<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class WebauthnSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clearResolvedInstances();
        Cache::flush();
    }

    public function test_user_without_webauthn_can_access_dashboard_and_settings()
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'password' => bcrypt('AdminPass123!'),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        $responseSettings = $this->actingAs($admin)->get(route('settings.index'));
        $responseSettings->assertStatus(200);
        $responseSettings->assertSee('Biometric 2FA');
    }

    public function test_user_with_webauthn_is_redirected_to_webauthn_login()
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'password' => bcrypt('AdminPass123!'),
        ]);

        // Insert a dummy key for this user
        DB::table('webauthn_keys')->insert([
            'user_id' => $admin->id,
            'name' => 'Test Security Key',
            'credentialId' => base64_encode('dummy_credential_id'),
            'type' => 'public-key',
            'transports' => json_encode(['internal']),
            'attestationType' => 'none',
            'trustPath' => json_encode([]),
            'aaguid' => '00000000-0000-0000-0000-000000000000',
            'credentialPublicKey' => 'dummy_public_key',
            'counter' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertTrue($admin->fresh()->hasWebauthnEnabled());

        // Perform login with valid password
        $loginResponse = $this->post('/login', [
            'portal' => 'admin',
            'login' => $admin->email,
            'password' => 'AdminPass123!',
        ]);

        // Should be redirected to webauthn.login
        $loginResponse->assertRedirect(route('webauthn.login'));
    }
}
