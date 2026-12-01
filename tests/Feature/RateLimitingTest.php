<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clearResolvedInstances();
        Cache::flush();
    }

    /**
     * Test login rate limiter throttles repeated failed attempts for an account on the same IP.
     */
    public function test_login_rate_limiter_throttles_excessive_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.100'])
                ->post('/login', [
                    'login' => 'student@example.com',
                    'password' => 'WrongPassword!',
                ]);

            // Normal failed attempt redirects back with validation error
            $response->assertSessionHasErrors();
        }

        // 6th attempt should hit rate limiter
        $response = $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.100'])
            ->post('/login', [
                'login' => 'student@example.com',
                'password' => 'WrongPassword!',
            ]);

        $response->assertSessionHasErrors('login');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('login'));
    }

    /**
     * Test campus NAT isolation: Another user on the same IP is NOT locked out when one user is throttled.
     */
    public function test_campus_nat_isolation_prevents_innocent_users_from_lockout(): void
    {
        // User A exhausts their 5 attempts on campus IP 10.0.0.50
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.50'])
                ->post('/login', [
                    'login' => 'user_a@example.com',
                    'password' => 'WrongPassword!',
                ]);
        }

        // User A is now throttled
        $responseA = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.50'])
            ->post('/login', [
                'login' => 'user_a@example.com',
                'password' => 'WrongPassword!',
            ]);
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('login'));

        // User B on the SAME IP tries to log in. They should NOT be blocked by User A's lockout!
        $responseB = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.50'])
            ->post('/login', [
                'login' => 'user_b@example.com',
                'password' => 'WrongPassword!',
            ]);

        // User B should receive standard invalid credentials error, NOT the rate limit lockout error
        $errors = session('errors')->get('login');
        $hasRateLimitMessage = false;
        foreach ((array) $errors as $err) {
            if (str_contains((string) $err, 'Too many login attempts')) {
                $hasRateLimitMessage = true;
            }
        }
        $this->assertFalse($hasRateLimitMessage, 'User B was incorrectly locked out by User A on the same campus IP.');
    }

    /**
     * Test login rate limiting works for Student ID numbers (e.g. 2026-00001).
     */
    public function test_login_rate_limiting_recognizes_student_id_numbers(): void
    {
        $studentNumber = '2026-00042';

        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '172.16.0.5'])
                ->post('/login', [
                    'login' => $studentNumber,
                    'password' => 'WrongSecret1!',
                ]);
        }

        // 6th attempt should be blocked
        $response = $this->withServerVariables(['REMOTE_ADDR' => '172.16.0.5'])
            ->post('/login', [
                'login' => $studentNumber,
                'password' => 'WrongSecret1!',
            ]);

        $this->assertStringContainsString('Too many login attempts', session('errors')->first('login'));
    }

    /**
     * Test contact form rate limiting allows 2 submissions and throttles 3rd.
     */
    public function test_contact_form_rate_limiting(): void
    {
        for ($i = 0; $i < 2; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.15'])
                ->post('/contact', [
                    'name' => 'John Doe',
                    'email' => 'john@example.com',
                    'subject' => 'Inquiry',
                    'message' => 'Hello CCA',
                ]);
        }

        // 3rd attempt within 1 minute from same IP
        $response = $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.15'])
            ->post('/contact', [
                'name' => 'John Doe',
                'email' => 'john@example.com',
                'subject' => 'Inquiry',
                'message' => 'Hello CCA again',
            ]);

        $response->assertStatus(429);
        $response->assertSee('Hold Your Horses!');
        $response->assertSee('🚦');
    }

    /**
     * Test concurrent exports lock prevents simultaneous heavy export jobs for same user.
     */
    public function test_prevent_concurrent_exports_blocks_parallel_requests(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'admin_permissions' => ['*'],
            'is_active' => true,
        ]);

        // Manually acquire lock as if an export is currently running
        $lockKey = 'active_export:user:' . $admin->id;
        $lock = Cache::lock($lockKey, 60);
        $this->assertTrue($lock->get());

        try {
            // Attempt another export while previous is in progress
            $response = $this->actingAs($admin)
                ->get(route('admin.reports.students.export'));

            // Should be redirected back with concurrency error or 429
            $response->assertSessionHas('error');
            $this->assertStringContainsString('currently being generated', session('error'));
        } finally {
            $lock->release();
        }
    }

    /**
     * Test chatbot rate limiter throttles excessive rapid requests and returns a friendly 429 response.
     */
    public function test_chatbot_rate_limiter_throttles_after_burst_limit(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.99'])
                ->postJson('/api/chatbot/query', [
                    'message'        => 'hi',
                    'conversationId' => 'test-rl-conv-1',
                ]);
            $response->assertOk();
        }

        // 9th request hits burst rate limiter (8 per minute)
        $throttled = $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.99'])
            ->postJson('/api/chatbot/query', [
                'message'        => 'hi',
                'conversationId' => 'test-rl-conv-1',
            ]);

        $throttled->assertStatus(429);
        $this->assertTrue($throttled->json('isRateLimited'));
        $this->assertStringContainsString('Mabilis po ang inyong pagpapadala', $throttled->json('reply'));
        $this->assertArrayHasKey('retryAfter', $throttled->json());
    }

    /**
     * Test repeated successful logins and logouts do not trigger 429 rate limit because limiters clear on auth & logout.
     */
    public function test_repeated_successful_logins_and_logouts_do_not_trigger_rate_limit(): void
    {
        $user = User::factory()->create([
            'email'    => 'teacher_test@ccalipacity.edu.ph',
            'role'     => 'teacher',
            'password' => bcrypt('Password123!'),
            'is_active'=> true,
        ]);

        for ($i = 0; $i < 8; $i++) {
            $loginRes = $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.150'])
                ->post('/login', [
                    'login'    => $user->email,
                    'password' => 'Password123!',
                    'portal'   => 'teacher',
                ]);

            $loginRes->assertSessionDoesntHaveErrors();
            $this->assertAuthenticatedAs($user);

            $logoutRes = $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.150'])
                ->post('/logout');

            $logoutRes->assertRedirect('/');
            $this->assertGuest();
        }
    }

    /**
     * Test multiple different users logging in and out consecutively from the exact SAME IP do not trigger 429.
     */
    public function test_multiple_different_users_logging_in_on_same_ip_do_not_trigger_rate_limit(): void
    {
        $sharedIp = '203.177.45.10'; // Simulated Shared Campus / Lab IP

        $teacher = User::factory()->create([
            'email'    => 'lab_teacher@ccalipacity.edu.ph',
            'role'     => 'teacher',
            'password' => bcrypt('Password123!'),
            'is_active'=> true,
        ]);

        $student = User::factory()->create([
            'email'             => 'lab_student@ccalipacity.edu.ph',
            'student_id_number' => '2026-00099',
            'role'              => 'student',
            'password'          => bcrypt('Password123!'),
            'is_active'         => true,
        ]);

        $parent = User::factory()->create([
            'email'    => 'lab_parent@gmail.com',
            'role'     => 'parent',
            'password' => bcrypt('Password123!'),
            'is_active'=> true,
        ]);

        $users = [
            ['user' => $teacher, 'portal' => 'teacher', 'login' => $teacher->email],
            ['user' => $student, 'portal' => 'student', 'login' => '2026-00099'],
            ['user' => $parent,  'portal' => 'parent',  'login' => $parent->email],
        ];

        // 3 rounds of all 3 users logging in and out on the same IP (9 total cycles)
        for ($round = 0; $round < 3; $round++) {
            foreach ($users as $entry) {
                $loginRes = $this->withServerVariables(['REMOTE_ADDR' => $sharedIp])
                    ->post('/login', [
                        'login'    => $entry['login'],
                        'password' => 'Password123!',
                        'portal'   => $entry['portal'],
                    ]);

                $loginRes->assertSessionDoesntHaveErrors();
                $this->assertAuthenticatedAs($entry['user']);

                $logoutRes = $this->withServerVariables(['REMOTE_ADDR' => $sharedIp])
                    ->post('/logout');

                $logoutRes->assertRedirect('/');
                $this->assertGuest();
            }
        }
    }
}
