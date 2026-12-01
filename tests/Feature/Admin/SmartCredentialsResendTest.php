<?php

namespace Tests\Feature\Admin;

use App\Mail\DualAccountActivationMail;
use App\Mail\ParentAccountAlreadyActiveMail;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SmartCredentialsResendTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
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

        $this->admin = User::create([
            'name'              => 'Admin User',
            'first_name'        => 'Admin',
            'last_name'         => 'System',
            'email'             => 'admin@cca.edu.ph',
            'role'              => 'admin',
            'password'          => Hash::make('AdminSecret123!'),
            'is_active'         => true,
        ]);
        $this->admin->email_verified_at = now();
        $this->admin->save();
    }

    public function test_dual_activation_resend_generates_temp_password_when_parent_has_never_logged_in(): void
    {
        Mail::fake();

        $parentUser = User::create([
            'name'                 => 'Grace Bautista',
            'first_name'           => 'Grace',
            'last_name'            => 'Bautista',
            'email'                => 'grace.bautista@test.com',
            'role'                 => 'parent',
            'password'             => Hash::make('OldTempPass123!'),
            'must_change_password' => true,
            'last_seen_at'         => null,
            'is_active'            => true,
        ]);

        $parent = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Grace',
            'last_name'  => 'Bautista',
            'email'      => 'grace.bautista@test.com',
            'phone'      => '09181234567',
        ]);

        $student = Student::create([
            'first_name'        => 'Mark',
            'last_name'         => 'Bautista',
            'student_number'    => '2026-9001',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->schoolYear->id,
            'guardian_email'    => 'grace.bautista@test.com',
            'guardian_name'     => 'Grace Bautista',
            'guardian_phone'    => '09181234567',
            'enrollment_status' => 'enrolled',
        ]);

        $student->parents()->attach($parent->id, ['relationship' => 'Mother']);

        $response = $this->actingAs($this->admin)->post(route('admin.registration.activate-dual'), [
            'student_id'          => $student->id,
            'parent_selection'    => 'from_sis',
            'custom_parent_name'  => 'Grace Bautista',
            'custom_parent_email' => 'grace.bautista@test.com',
            'relationship'        => 'Mother',
            'is_resend'           => 1,
        ]);

        $response->assertSessionHas('success');

        $parentUser->refresh();
        // Since parent never logged in, fresh temporary password was generated and must_change_password is true
        $this->assertFalse(Hash::check('OldTempPass123!', $parentUser->password));
        $this->assertTrue($parentUser->must_change_password);

        Mail::assertSent(DualAccountActivationMail::class, function ($mail) {
            return $mail->hasTo('grace.bautista@test.com');
        });
        Mail::assertNotSent(ParentAccountAlreadyActiveMail::class);
    }

    public function test_dual_activation_resend_preserves_password_and_sends_reset_link_when_parent_already_active(): void
    {
        Mail::fake();

        $personalPassword = Hash::make('EstablishedParentSecret2026!');
        $parentUser = User::create([
            'name'                 => 'Grace Bautista',
            'first_name'           => 'Grace',
            'last_name'            => 'Bautista',
            'email'                => 'grace.bautista@test.com',
            'role'                 => 'parent',
            'password'             => $personalPassword,
            'must_change_password' => false,
            'last_seen_at'         => now()->subDays(3),
            'is_active'            => true,
        ]);

        $parent = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Grace',
            'last_name'  => 'Bautista',
            'email'      => 'grace.bautista@test.com',
            'phone'      => '09181234567',
        ]);

        $studentUser = User::create([
            'name'                 => 'Mark Bautista',
            'first_name'           => 'Mark',
            'last_name'            => 'Bautista',
            'email'                => '2026-9002@cca.edu.ph',
            'role'                 => 'student',
            'password'             => Hash::make('StudentSecret123!'),
            'must_change_password' => false,
            'last_seen_at'         => now()->subDays(2),
            'is_active'            => true,
        ]);

        $student = Student::create([
            'user_id'           => $studentUser->id,
            'first_name'        => 'Mark',
            'last_name'         => 'Bautista',
            'student_number'    => '2026-9002',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->schoolYear->id,
            'guardian_email'    => 'grace.bautista@test.com',
            'guardian_name'     => 'Grace Bautista',
            'guardian_phone'    => '09181234567',
            'enrollment_status' => 'enrolled',
        ]);

        $student->parents()->attach($parent->id, ['relationship' => 'Mother']);

        $response = $this->actingAs($this->admin)->post(route('admin.registration.activate-dual'), [
            'student_id'          => $student->id,
            'parent_selection'    => 'from_sis',
            'custom_parent_name'  => 'Grace Bautista',
            'custom_parent_email' => 'grace.bautista@test.com',
            'relationship'        => 'Mother',
            'is_resend'           => 1,
        ]);

        $response->assertSessionHas('success');

        $parentUser->refresh();
        // Crucial invariant: Existing established password must remain completely untouched!
        $this->assertTrue(Hash::check('EstablishedParentSecret2026!', $parentUser->password));
        $this->assertFalse($parentUser->must_change_password);

        // Password reset token must be saved
        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'grace.bautista@test.com',
        ]);

        Mail::assertSent(ParentAccountAlreadyActiveMail::class, function ($mail) {
            return $mail->hasTo('grace.bautista@test.com')
                && str_contains($mail->resetUrl, 'reset-password')
                && str_contains($mail->loginUrl, 'login/parent');
        });
        Mail::assertNotSent(DualAccountActivationMail::class);
    }

    public function test_parent_controller_resend_credentials_preserves_password_for_active_parents(): void
    {
        Mail::fake();

        $personalPassword = Hash::make('ActiveMom2026#Secure');
        $parentUser = User::create([
            'name'                 => 'Leah Navarro',
            'first_name'           => 'Leah',
            'last_name'            => 'Navarro',
            'email'                => 'leah.navarro@test.com',
            'role'                 => 'parent',
            'password'             => $personalPassword,
            'must_change_password' => false,
            'last_seen_at'         => now()->subDay(),
            'is_active'            => true,
        ]);

        $parent = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Leah',
            'last_name'  => 'Navarro',
            'email'      => 'leah.navarro@test.com',
            'phone'      => '09191234567',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.parents.resend-credentials', $parent));

        $response->assertSessionHas('success');

        $parentUser->refresh();
        $this->assertTrue(Hash::check('ActiveMom2026#Secure', $parentUser->password));

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'leah.navarro@test.com',
        ]);

        Mail::assertSent(ParentAccountAlreadyActiveMail::class, function ($mail) {
            return $mail->hasTo('leah.navarro@test.com');
        });
    }

    public function test_parent_controller_resend_credentials_generates_new_pass_for_never_logged_in_parent(): void
    {
        Mail::fake();

        $initialHash = Hash::make('UnopenedTemp123!');
        $parentUser = User::create([
            'name'                 => 'Noel Rivera',
            'first_name'           => 'Noel',
            'last_name'            => 'Rivera',
            'email'                => 'noel.rivera@test.com',
            'role'                 => 'parent',
            'password'             => $initialHash,
            'must_change_password' => true,
            'last_seen_at'         => null,
            'is_active'            => true,
        ]);

        $parent = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Noel',
            'last_name'  => 'Rivera',
            'email'      => 'noel.rivera@test.com',
            'phone'      => '09201234567',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.parents.resend-credentials', $parent));

        $response->assertSessionHas('success');

        $parentUser->refresh();
        // Since never logged in, temp password was regenerated
        $this->assertFalse(Hash::check('UnopenedTemp123!', $parentUser->password));
        $this->assertTrue($parentUser->must_change_password);
    }

    public function test_resend_when_student_already_active_preserves_student_password_and_resets_unlogged_parent(): void
    {
        Mail::fake();

        // 1. Student has logged in and changed their password
        $studentUser = User::create([
            'name'                 => 'Alex Rivera',
            'first_name'           => 'Alex',
            'last_name'            => 'Rivera',
            'email'                => '2026-9099@cca.edu.ph',
            'role'                 => 'student',
            'password'             => Hash::make('StudentCustomPass2026!'),
            'must_change_password' => false,
            'last_seen_at'         => now()->subHours(2),
            'is_active'            => true,
        ]);

        $student = Student::create([
            'user_id'           => $studentUser->id,
            'first_name'        => 'Alex',
            'last_name'         => 'Rivera',
            'student_number'    => '2026-9099',
            'grade_level'       => 'Grade 2',
            'school_year_id'    => $this->schoolYear->id,
            'guardian_email'    => 'parent.alex@test.com',
            'guardian_name'     => 'Danilo Rivera',
            'guardian_phone'    => '09221234567',
            'enrollment_status' => 'enrolled',
        ]);

        // 2. Parent has never logged in yet
        $parentUser = User::create([
            'name'                 => 'Danilo Rivera',
            'first_name'           => 'Danilo',
            'last_name'            => 'Rivera',
            'email'                => 'parent.alex@test.com',
            'role'                 => 'parent',
            'password'             => Hash::make('ParentTemp123!'),
            'must_change_password' => true,
            'last_seen_at'         => null,
            'is_active'            => true,
        ]);

        $parent = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Danilo',
            'last_name'  => 'Rivera',
            'email'      => 'parent.alex@test.com',
            'phone'      => '09221234567',
        ]);

        $student->parents()->attach($parent->id, ['relationship' => 'Father']);

        // Resend credentials
        $response = $this->actingAs($this->admin)->post(route('admin.registration.activate-dual'), [
            'student_id'          => $student->id,
            'parent_selection'    => 'from_sis',
            'custom_parent_name'  => 'Danilo Rivera',
            'custom_parent_email' => 'parent.alex@test.com',
            'relationship'        => 'Father',
            'is_resend'           => 1,
            'credential_target'   => 'both',
        ]);

        $response->assertSessionHas('success');

        $studentUser->refresh();
        $parentUser->refresh();

        // Critical Invariant: Active student password MUST NOT be wiped, must_change_password must remain false
        $this->assertTrue(Hash::check('StudentCustomPass2026!', $studentUser->password), 'Student password was incorrectly overwritten during resend!');
        $this->assertFalse($studentUser->must_change_password, 'Student must_change_password was incorrectly set to true!');

        // Parent never logged in, so parent received fresh temp pass
        $this->assertFalse(Hash::check('ParentTemp123!', $parentUser->password));
        $this->assertTrue($parentUser->must_change_password);

        // Mail sent was DualAccountActivationMail where $studentPassword is null
        Mail::assertSent(DualAccountActivationMail::class, function ($mail) {
            return $mail->hasTo('parent.alex@test.com')
                && $mail->studentPassword === null
                && $mail->parentPassword !== null;
        });
    }

    public function test_selective_resend_parent_only_does_not_touch_student(): void
    {
        Mail::fake();

        $studentUser = User::create([
            'name'                 => 'Maya Gomez',
            'first_name'           => 'Maya',
            'last_name'            => 'Gomez',
            'email'                => '2026-9088@cca.edu.ph',
            'role'                 => 'student',
            'password'             => Hash::make('MayaPassword2026!'),
            'must_change_password' => false,
            'last_seen_at'         => now()->subHour(),
            'is_active'            => true,
        ]);

        $student = Student::create([
            'user_id'           => $studentUser->id,
            'first_name'        => 'Maya',
            'last_name'         => 'Gomez',
            'student_number'    => '2026-9088',
            'grade_level'       => 'Grade 3',
            'school_year_id'    => $this->schoolYear->id,
            'guardian_email'    => 'maya.mom@test.com',
            'guardian_name'     => 'Elena Gomez',
            'guardian_phone'    => '09231234567',
            'enrollment_status' => 'enrolled',
        ]);

        $parentUser = User::create([
            'name'                 => 'Elena Gomez',
            'first_name'           => 'Elena',
            'last_name'            => 'Gomez',
            'email'                => 'maya.mom@test.com',
            'role'                 => 'parent',
            'password'             => Hash::make('ElenaOldTempPass!'),
            'must_change_password' => true,
            'last_seen_at'         => null,
            'is_active'            => true,
        ]);

        $parent = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Elena',
            'last_name'  => 'Gomez',
            'email'      => 'maya.mom@test.com',
            'phone'      => '09231234567',
        ]);

        $student->parents()->attach($parent->id, ['relationship' => 'Mother']);

        $response = $this->actingAs($this->admin)->post(route('admin.registration.activate-dual'), [
            'student_id'          => $student->id,
            'parent_selection'    => 'from_sis',
            'custom_parent_name'  => 'Elena Gomez',
            'custom_parent_email' => 'maya.mom@test.com',
            'relationship'        => 'Mother',
            'is_resend'           => 1,
            'credential_target'   => 'parent_only',
        ]);

        $response->assertSessionHas('success');

        $studentUser->refresh();
        $parentUser->refresh();

        // Student user is completely untouched
        $this->assertTrue(Hash::check('MayaPassword2026!', $studentUser->password));
        $this->assertFalse($studentUser->must_change_password);

        // Parent received new credentials
        $this->assertFalse(Hash::check('ElenaOldTempPass!', $parentUser->password));
    }

    public function test_selective_resend_student_only_does_not_touch_parent(): void
    {
        Mail::fake();

        $studentUser = User::create([
            'name'                 => 'Sam Torres',
            'first_name'           => 'Sam',
            'last_name'            => 'Torres',
            'email'                => '2026-9077@cca.edu.ph',
            'role'                 => 'student',
            'password'             => Hash::make('SamOldPass!'),
            'must_change_password' => false,
            'last_seen_at'         => now()->subDays(5),
            'is_active'            => true,
        ]);

        $student = Student::create([
            'user_id'           => $studentUser->id,
            'first_name'        => 'Sam',
            'last_name'         => 'Torres',
            'student_number'    => '2026-9077',
            'grade_level'       => 'Grade 4',
            'school_year_id'    => $this->schoolYear->id,
            'guardian_email'    => 'sam.dad@test.com',
            'guardian_name'     => 'Carlos Torres',
            'guardian_phone'    => '09241234567',
            'enrollment_status' => 'enrolled',
        ]);

        $parentUser = User::create([
            'name'                 => 'Carlos Torres',
            'first_name'           => 'Carlos',
            'last_name'            => 'Torres',
            'email'                => 'sam.dad@test.com',
            'role'                 => 'parent',
            'password'             => Hash::make('CarlosEstablished2026!'),
            'must_change_password' => false,
            'last_seen_at'         => now()->subDay(),
            'is_active'            => true,
        ]);

        $parent = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Carlos',
            'last_name'  => 'Torres',
            'email'      => 'sam.dad@test.com',
            'phone'      => '09241234567',
        ]);

        $student->parents()->attach($parent->id, ['relationship' => 'Father']);

        $response = $this->actingAs($this->admin)->post(route('admin.registration.activate-dual'), [
            'student_id'          => $student->id,
            'parent_selection'    => 'from_sis',
            'custom_parent_name'  => 'Carlos Torres',
            'custom_parent_email' => 'sam.dad@test.com',
            'relationship'        => 'Father',
            'is_resend'           => 1,
            'credential_target'   => 'student_only',
        ]);

        $response->assertSessionHas('success');

        $studentUser->refresh();
        $parentUser->refresh();

        // Student temp pass regenerated and must change password
        $this->assertFalse(Hash::check('SamOldPass!', $studentUser->password));
        $this->assertTrue($studentUser->must_change_password);

        // Parent password completely untouched
        $this->assertTrue(Hash::check('CarlosEstablished2026!', $parentUser->password));
        $this->assertFalse($parentUser->must_change_password);
    }
}
