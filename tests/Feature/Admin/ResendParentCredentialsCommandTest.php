<?php

namespace Tests\Feature\Admin;

use App\Mail\AccountCredentialsMail;
use App\Mail\DualAccountActivationMail;
use App\Mail\ParentAccountAlreadyActiveMail;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ResendParentCredentialsCommandTest extends TestCase
{
    use RefreshDatabase;

    protected SchoolYear $schoolYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date'   => '2027-03-31',
            'is_current' => true,
        ]);
    }

    public function test_resend_parent_credentials_by_email_updates_password_and_dispatches_mail(): void
    {
        Mail::fake();

        $initialPassword = Hash::make('OldSecretPassword123!');
        $parentUser = User::create([
            'name'                 => 'Maria Santos',
            'first_name'           => 'Maria',
            'last_name'            => 'Santos',
            'email'                => 'maria.santos@test.com',
            'role'                 => 'parent',
            'password'             => $initialPassword,
            'must_change_password' => false,
            'is_active'            => true,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Maria',
            'last_name'  => 'Santos',
            'email'      => 'maria.santos@test.com',
            'phone'      => '09123456789',
        ]);

        $this->artisan('cca:resend-parent-credentials', ['--email' => 'maria.santos@test.com'])
            ->assertSuccessful();

        $parentUser->refresh();

        // Password must have changed and must_change_password set to true
        $this->assertFalse(Hash::check('OldSecretPassword123!', $parentUser->password));
        $this->assertTrue($parentUser->must_change_password);

        Mail::assertSent(AccountCredentialsMail::class, function ($mail) {
            return $mail->hasTo('maria.santos@test.com');
        });
    }

    public function test_resend_credentials_by_student_number_dispatches_dual_credentials_to_guardian(): void
    {
        Mail::fake();

        $studentUser = User::create([
            'name'              => 'Juan Santos',
            'first_name'        => 'Juan',
            'last_name'         => 'Santos',
            'student_id_number' => '2026-8888',
            'role'              => 'student',
            'password'          => Hash::make('OldStudentPwd123!'),
            'is_active'         => true,
        ]);

        $student = Student::create([
            'user_id'              => $studentUser->id,
            'first_name'           => 'Juan',
            'last_name'            => 'Santos',
            'student_number'       => '2026-8888',
            'grade_level'          => 'Grade 1',
            'school_year_id'       => $this->schoolYear->id,
            'guardian_email'       => 'guardian.santos@test.com',
            'guardian_name'        => 'Jose Santos',
            'guardian_phone'       => '09987654321',
            'enrollment_status'    => 'enrolled',
        ]);

        $this->artisan('credentials:resend-parent', ['--student' => '2026-8888'])
            ->assertSuccessful();

        Mail::assertSent(DualAccountActivationMail::class, function ($mail) {
            return $mail->hasTo('guardian.santos@test.com');
        });

        $student->refresh();
        $this->assertNotNull($student->credentials_sent_at);
    }

    public function test_dry_run_does_not_modify_password_or_send_email(): void
    {
        Mail::fake();

        $initialHash = Hash::make('DoNotTouchMe123!');
        $parentUser = User::create([
            'name'                 => 'Rosa Santos',
            'first_name'           => 'Rosa',
            'last_name'            => 'Santos',
            'email'                => 'rosa.santos@test.com',
            'role'                 => 'parent',
            'password'             => $initialHash,
            'must_change_password' => false,
            'is_active'            => true,
        ]);

        $this->artisan('parent:resend-credentials', [
            '--email'   => 'rosa.santos@test.com',
            '--dry-run' => true,
        ])->assertSuccessful();

        $parentUser->refresh();

        // Password must remain untouched
        $this->assertTrue(Hash::check('DoNotTouchMe123!', $parentUser->password));
        $this->assertFalse($parentUser->must_change_password);

        Mail::assertNothingSent();
    }

    public function test_resend_to_active_parent_who_already_logged_in_preserves_password_and_sends_reset_mail(): void
    {
        Mail::fake();

        $establishedPassword = Hash::make('MyPersonalPassword2026!');
        $parentUser = User::create([
            'name'                 => 'Carmela Cruz',
            'first_name'           => 'Carmela',
            'last_name'            => 'Cruz',
            'email'                => 'carmela.cruz@test.com',
            'role'                 => 'parent',
            'password'             => $establishedPassword,
            'must_change_password' => false,
            'last_seen_at'         => now()->subDays(2),
            'is_active'            => true,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Carmela',
            'last_name'  => 'Cruz',
            'email'      => 'carmela.cruz@test.com',
            'phone'      => '09171234567',
        ]);

        $this->artisan('cca:resend-parent-credentials', ['--email' => 'carmela.cruz@test.com'])->run();

        $parentUser->refresh();

        // Password MUST NOT be overwritten!
        $this->assertTrue(Hash::check('MyPersonalPassword2026!', $parentUser->password));
        $this->assertFalse($parentUser->must_change_password);

        // Password reset token must be created in password_reset_tokens
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'carmela.cruz@test.com',
        ]);

        Mail::assertSent(ParentAccountAlreadyActiveMail::class, function ($mail) {
            return $mail->hasTo('carmela.cruz@test.com') && str_contains($mail->resetUrl, 'reset-password');
        });
    }

    public function test_force_reset_option_overrides_established_password_when_explicitly_requested(): void
    {
        Mail::fake();

        $establishedPassword = Hash::make('MyPersonalPassword2026!');
        $parentUser = User::create([
            'name'                 => 'Diego Luna',
            'first_name'           => 'Diego',
            'last_name'            => 'Luna',
            'email'                => 'diego.luna@test.com',
            'role'                 => 'parent',
            'password'             => $establishedPassword,
            'must_change_password' => false,
            'last_seen_at'         => now()->subDays(1),
            'is_active'            => true,
        ]);

        $this->artisan('cca:resend-parent-credentials', [
            '--email'         => 'diego.luna@test.com',
            '--force-reset'   => true,
        ])->run();

        $parentUser->refresh();

        // Password MUST be changed when --force-reset is passed
        $this->assertFalse(Hash::check('MyPersonalPassword2026!', $parentUser->password));
        $this->assertTrue($parentUser->must_change_password);

        Mail::assertSent(AccountCredentialsMail::class, function ($mail) {
            return $mail->hasTo('diego.luna@test.com');
        });
    }
}
