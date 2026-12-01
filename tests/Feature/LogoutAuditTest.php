<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LogoutAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clearResolvedInstances();
        Cache::flush();
    }

    public function test_faculty_login_logout_then_admin_login_logout_flow(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
            'password' => bcrypt('Password123!'),
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'password' => bcrypt('Password123!'),
        ]);

        // Step 1: Faculty logs in
        $res1 = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->post('/login', [
                'login' => $teacher->email,
                'password' => 'Password123!',
                'portal' => 'teacher',
            ]);
        $this->assertAuthenticatedAs($teacher);

        // Step 2: Faculty logs out
        $res2 = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->post('/logout');
        $this->assertGuest();
        $res2->assertRedirect('/');

        // Step 3: Admin logs in
        $res3 = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->post('/login', [
                'login' => $admin->email,
                'password' => 'Password123!',
                'portal' => 'admin',
            ]);
        $this->assertAuthenticatedAs($admin);

        // Step 4: Admin logs out
        $res4 = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->post('/logout');
        $this->assertGuest();
        $this->assertNotEquals(429, $res4->getStatusCode());
        $res4->assertRedirect('/');
    }
}
