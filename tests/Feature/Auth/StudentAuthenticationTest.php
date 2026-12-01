<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_log_in_using_student_id_number(): void
    {
        $studentUser = User::create([
            'name' => 'Denzel Blu Garcia',
            'first_name' => 'Denzel Blu',
            'last_name' => 'Garcia',
            'email' => null,
            'role' => 'student',
            'student_id_number' => '23-039',
            'password' => Hash::make('Secret123!'),
            'is_active' => true,
        ]);

        $response = $this->post(route('login'), [
            'portal' => 'student',
            'login' => '23-039',
            'password' => 'Secret123!',
        ]);

        $response->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($studentUser);
    }

    public function test_student_can_log_in_without_hyphen_in_student_id(): void
    {
        $studentUser = User::create([
            'name' => 'Denzel Blu Garcia',
            'first_name' => 'Denzel Blu',
            'last_name' => 'Garcia',
            'email' => null,
            'role' => 'student',
            'student_id_number' => '23-039',
            'password' => Hash::make('Secret123!'),
            'is_active' => true,
        ]);

        $response = $this->post(route('login'), [
            'portal' => 'student',
            'login' => '23039',
            'password' => 'Secret123!',
        ]);

        $response->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($studentUser);
    }

    public function test_student_can_request_password_reset_using_student_id(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $studentUser = User::create([
            'name' => 'Denzel Blu Garcia',
            'first_name' => 'Denzel Blu',
            'last_name' => 'Garcia',
            'email' => null,
            'role' => 'student',
            'student_id_number' => '23-039',
            'password' => Hash::make('Secret123!'),
            'is_active' => true,
        ]);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'student_number' => '23-039',
            'first_name' => 'Denzel Blu',
            'last_name' => 'Garcia',
            'grade_level' => 'Grade 5',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'guardian_name' => 'Shiela Marie Garcia',
            'guardian_email' => 'guardian@gmail.com',
            'credentials_sent_at' => now(),
        ]);

        $response = $this->post(route('password.email'), [
            'identifier' => '23-039',
        ]);

        $response->assertSessionHas('status');
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => '23-039',
        ]);

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\ParentPasswordResetMail::class, function ($mail) {
            return $mail->hasTo('guardian@gmail.com');
        });
    }

    public function test_student_can_reset_password_with_token(): void
    {
        $studentUser = User::create([
            'name' => 'Denzel Blu Garcia',
            'first_name' => 'Denzel Blu',
            'last_name' => 'Garcia',
            'email' => null,
            'role' => 'student',
            'student_id_number' => '23-039',
            'password' => Hash::make('OldPassword123!'),
            'is_active' => true,
        ]);

        \Illuminate\Support\Facades\DB::table('password_reset_tokens')->insert([
            'email' => '23-039',
            'token' => Hash::make('valid-token-string'),
            'created_at' => now(),
        ]);

        $response = $this->post(route('password.update'), [
            'token' => 'valid-token-string',
            'email' => '23-039',
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ]);

        $response->assertRedirect(route('login', ['portal' => 'student']));
        $this->assertTrue(Hash::check('NewSecurePassword123!', $studentUser->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => '23-039']);
    }
}
