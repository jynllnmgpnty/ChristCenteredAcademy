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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationHubTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name'       => 'System Administrator',
            'first_name' => 'System',
            'last_name'  => 'Admin',
            'email'      => 'admin@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'admin',
            'is_active'  => true,
        ]);
    }

    public function test_guest_is_redirected_to_admissions_when_visiting_public_register(): void
    {
        $response = $this->get(route('register'));
        $response->assertRedirect(route('admissions'));
        $response->assertSessionHas('info');
    }

    public function test_guest_cannot_access_admin_registration_hub(): void
    {
        $response = $this->get(route('admin.registration.index'));
        $response->assertRedirect(route('login', ['portal' => 'admin']));
    }

    public function test_admin_can_access_registration_hub(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.registration.index'));
        $response->assertStatus(200);
        $response->assertSee('Registration & Admissions Hub');
        $response->assertSee('Register New Student');
        $response->assertSee('Register New Parent');
    }

    public function test_admin_can_link_student_to_parent(): void
    {
        $admin = $this->createAdmin();

        $student = Student::create([
            'first_name'        => 'Gabriel',
            'last_name'         => 'Santos',
            'student_number'    => '2026-REG-01',
            'grade_level'       => 'Grade 9',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'full_payment',
        ]);

        $parent = ParentRecord::create([
            'first_name' => 'Elena',
            'last_name'  => 'Santos',
            'email'      => 'elena.santos@example.com',
            'phone'      => '0917-111-2222',
        ]);

        $linkPayload = [
            'parent_id'    => $parent->id,
            'student_id'   => $student->id,
            'relationship' => 'Mother',
        ];

        $response = $this->actingAs($admin)->post(route('admin.registration.link'), $linkPayload);

        $response->assertRedirect(route('admin.registration.index', ['tab' => 'parents']));
        $this->assertTrue($parent->students->contains($student->id));
    }

    public function test_admin_can_approve_and_enroll_pending_student(): void
    {
        $admin = $this->createAdmin();

        $student = Student::create([
            'first_name'        => 'Bea',
            'last_name'         => 'Alonzo',
            'student_number'    => 'APP-2026-9999',
            'grade_level'       => 'Grade 7',
            'enrollment_status' => 'pending',
            'payment_scheme'    => 'installment',
        ]);

        $response = $this->actingAs($admin)->patch(route('admin.registration.approve', $student->id));

        $student->refresh();
        $this->assertEquals('enrolled', $student->enrollment_status);
        $this->assertNotNull($student->date_enrolled);
    }

    public function test_parents_tab_can_filter_by_child_grade(): void
    {
        $admin = $this->createAdmin();

        $studentGrade1 = Student::create([
            'first_name'        => 'Leo',
            'last_name'         => 'Cruz',
            'student_number'    => '2026-G1-01',
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
        ]);

        $studentGrade10 = Student::create([
            'first_name'        => 'Rosa',
            'last_name'         => 'Diaz',
            'student_number'    => '2026-G10-01',
            'grade_level'       => 'Grade 10',
            'enrollment_status' => 'enrolled',
        ]);

        $parent1 = ParentRecord::create([
            'first_name' => 'Maria',
            'last_name'  => 'Cruz',
            'email'      => 'maria.cruz@test.com',
            'phone'      => '0917-123-4567',
        ]);
        $parent1->students()->attach($studentGrade1->id, ['relationship' => 'Mother']);

        $parent2 = ParentRecord::create([
            'first_name' => 'Eduardo',
            'last_name'  => 'Diaz',
            'email'      => 'eduardo.diaz@test.com',
            'phone'      => '0917-987-6543',
        ]);
        $parent2->students()->attach($studentGrade10->id, ['relationship' => 'Father']);

        // Filter by Grade 1
        $response = $this->actingAs($admin)->get(route('admin.registration.index', [
            'tab' => 'parents',
            'child_grade' => 'Grade 1',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Maria Cruz');
        $response->assertDontSee('Eduardo Diaz');

        // Filter by Grade 10
        $responseGrade10 = $this->actingAs($admin)->get(route('admin.registration.index', [
            'tab' => 'parents',
            'child_grade' => 'Grade 10',
        ]));

        $responseGrade10->assertStatus(200);
        $responseGrade10->assertSee('Eduardo Diaz');
        $responseGrade10->assertDontSee('Maria Cruz');
    }

    public function test_parents_tab_can_filter_by_credential_status_resend_and_reset_link(): void
    {
        $admin = $this->createAdmin();

        // 1. Unlogged Parent (Resend)
        $unloggedUser = User::create([
            'name'                 => 'Unlogged Mom',
            'first_name'           => 'Unlogged',
            'last_name'            => 'Mom',
            'email'                => 'unlogged.mom@test.com',
            'role'                 => 'parent',
            'password'             => Hash::make('TempPass123!'),
            'must_change_password' => true,
            'last_seen_at'         => null,
            'is_active'            => true,
        ]);
        $parentUnlogged = ParentRecord::create([
            'user_id'    => $unloggedUser->id,
            'first_name' => 'Unlogged',
            'last_name'  => 'Mom',
            'email'      => 'unlogged.mom@test.com',
        ]);

        // 2. Active Parent (Reset Link)
        $activeUser = User::create([
            'name'                 => 'Active Dad',
            'first_name'           => 'Active',
            'last_name'            => 'Dad',
            'email'                => 'active.dad@test.com',
            'role'                 => 'parent',
            'password'             => Hash::make('ActivePass123!'),
            'must_change_password' => false,
            'last_seen_at'         => now()->subDays(2),
            'is_active'            => true,
        ]);
        $parentActive = ParentRecord::create([
            'user_id'    => $activeUser->id,
            'first_name' => 'Active',
            'last_name'  => 'Dad',
            'email'      => 'active.dad@test.com',
        ]);

        // Filter by 'resend'
        $responseResend = $this->actingAs($admin)->get(route('admin.registration.index', [
            'tab' => 'parents',
            'credential_status' => 'resend',
        ]));
        $responseResend->assertStatus(200);
        $responseResend->assertSee('Unlogged Mom');
        $responseResend->assertDontSee('Active Dad');

        // Filter by 'reset_link'
        $responseReset = $this->actingAs($admin)->get(route('admin.registration.index', [
            'tab' => 'parents',
            'credential_status' => 'reset_link',
        ]));
        $responseReset->assertStatus(200);
        $responseReset->assertSee('Active Dad');
        $responseReset->assertDontSee('Unlogged Mom');
    }

    public function test_admin_can_bulk_resend_smart_dispatch_to_parents(): void
    {
        Mail::fake();
        $admin = $this->createAdmin();

        $unloggedUser = User::create([
            'name'                 => 'Parent Alpha',
            'first_name'           => 'Parent',
            'last_name'            => 'Alpha',
            'email'                => 'alpha@test.com',
            'role'                 => 'parent',
            'password'             => Hash::make('OldAlpha123!'),
            'must_change_password' => true,
            'last_seen_at'         => null,
            'is_active'            => true,
        ]);

        $parentAlpha = ParentRecord::create([
            'user_id'    => $unloggedUser->id,
            'first_name' => 'Parent',
            'last_name'  => 'Alpha',
            'email'      => 'alpha@test.com',
        ]);

        $studentAlpha = Student::create([
            'first_name'        => 'Child',
            'last_name'         => 'Alpha',
            'student_number'    => '2026-ALPHA-01',
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
        ]);
        $parentAlpha->students()->attach($studentAlpha->id, ['relationship' => 'Mother']);

        $activeUser = User::create([
            'name'                 => 'Parent Beta',
            'first_name'           => 'Parent',
            'last_name'            => 'Beta',
            'email'                => 'beta@test.com',
            'role'                 => 'parent',
            'password'             => Hash::make('EstablishedBeta123!'),
            'must_change_password' => false,
            'last_seen_at'         => now()->subDay(),
            'is_active'            => true,
        ]);
        $parentBeta = ParentRecord::create([
            'user_id'    => $activeUser->id,
            'first_name' => 'Parent',
            'last_name'  => 'Beta',
            'email'      => 'beta@test.com',
        ]);

        $response = $this->actingAs($admin)->post(route('admin.parents.bulk-resend'), [
            'parent_ids'  => [$parentAlpha->id, $parentBeta->id],
            'action_type' => 'smart',
        ]);

        $response->assertSessionHas('success');

        $unloggedUser->refresh();
        $activeUser->refresh();

        // Unlogged parent gets new temp pass
        $this->assertFalse(Hash::check('OldAlpha123!', $unloggedUser->password));
        $this->assertTrue($unloggedUser->must_change_password);

        // Active parent established password remains untouched
        $this->assertTrue(Hash::check('EstablishedBeta123!', $activeUser->password));
        $this->assertFalse($activeUser->must_change_password);

        // Mail assertions: Alpha gets credentials, Beta gets reset link
        Mail::assertSent(DualAccountActivationMail::class, function ($mail) {
            return $mail->hasTo('alpha@test.com');
        });
        Mail::assertSent(ParentAccountAlreadyActiveMail::class, function ($mail) {
            return $mail->hasTo('beta@test.com');
        });
    }

    public function test_admin_can_bulk_resend_temp_credentials_only(): void
    {
        Mail::fake();
        $admin = $this->createAdmin();

        $unloggedUser = User::create([
            'name'                 => 'Parent Gamma',
            'first_name'           => 'Parent',
            'last_name'            => 'Gamma',
            'email'                => 'gamma@test.com',
            'role'                 => 'parent',
            'password'             => Hash::make('OldGamma123!'),
            'must_change_password' => true,
            'last_seen_at'         => null,
            'is_active'            => true,
        ]);
        $parentGamma = ParentRecord::create([
            'user_id'    => $unloggedUser->id,
            'first_name' => 'Parent',
            'last_name'  => 'Gamma',
            'email'      => 'gamma@test.com',
        ]);

        $activeUser = User::create([
            'name'                 => 'Parent Delta',
            'first_name'           => 'Parent',
            'last_name'            => 'Delta',
            'email'                => 'delta@test.com',
            'role'                 => 'parent',
            'password'             => Hash::make('DeltaSecret123!'),
            'must_change_password' => false,
            'last_seen_at'         => now()->subHour(),
            'is_active'            => true,
        ]);
        $parentDelta = ParentRecord::create([
            'user_id'    => $activeUser->id,
            'first_name' => 'Parent',
            'last_name'  => 'Delta',
            'email'      => 'delta@test.com',
        ]);

        // Action type is 'resend' (temp pass only): Active Delta must be skipped!
        $response = $this->actingAs($admin)->post(route('admin.parents.bulk-resend'), [
            'parent_ids'  => [$parentGamma->id, $parentDelta->id],
            'action_type' => 'resend',
        ]);

        $response->assertSessionHas('success');

        // Gamma got updated
        $unloggedUser->refresh();
        $this->assertFalse(Hash::check('OldGamma123!', $unloggedUser->password));

        // Delta was safely skipped, password untouched
        $activeUser->refresh();
        $this->assertTrue(Hash::check('DeltaSecret123!', $activeUser->password));

        Mail::assertSent(AccountCredentialsMail::class, function ($mail) {
            return $mail->hasTo('gamma@test.com');
        });
        Mail::assertNotSent(ParentAccountAlreadyActiveMail::class);
    }

    public function test_admin_can_bulk_send_reset_links_only(): void
    {
        Mail::fake();
        $admin = $this->createAdmin();

        $unloggedUser = User::create([
            'name'                 => 'Parent Epsilon',
            'first_name'           => 'Parent',
            'last_name'            => 'Epsilon',
            'email'                => 'epsilon@test.com',
            'role'                 => 'parent',
            'password'             => Hash::make('OldEpsilon123!'),
            'must_change_password' => true,
            'last_seen_at'         => null,
            'is_active'            => true,
        ]);
        $parentEpsilon = ParentRecord::create([
            'user_id'    => $unloggedUser->id,
            'first_name' => 'Parent',
            'last_name'  => 'Epsilon',
            'email'      => 'epsilon@test.com',
        ]);

        $activeUser = User::create([
            'name'                 => 'Parent Zeta',
            'first_name'           => 'Parent',
            'last_name'            => 'Zeta',
            'email'                => 'zeta@test.com',
            'role'                 => 'parent',
            'password'             => Hash::make('ZetaSecret123!'),
            'must_change_password' => false,
            'last_seen_at'         => now()->subDay(),
            'is_active'            => true,
        ]);
        $parentZeta = ParentRecord::create([
            'user_id'    => $activeUser->id,
            'first_name' => 'Parent',
            'last_name'  => 'Zeta',
            'email'      => 'zeta@test.com',
        ]);

        // Action type is 'reset_link': Unlogged Epsilon must be skipped!
        $response = $this->actingAs($admin)->post(route('admin.parents.bulk-resend'), [
            'parent_ids'  => [$parentEpsilon->id, $parentZeta->id],
            'action_type' => 'reset_link',
        ]);

        $response->assertSessionHas('success');

        Mail::assertSent(ParentAccountAlreadyActiveMail::class, function ($mail) {
            return $mail->hasTo('zeta@test.com');
        });
        Mail::assertNotSent(DualAccountActivationMail::class);
    }

    public function test_admin_can_delete_parent_record_detaching_students_without_deleting_them(): void
    {
        $admin = $this->createAdmin();
        $schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'is_current' => true,
            'start_date' => now(),
            'end_date'   => now()->addYear(),
        ]);

        $parentUser = User::create([
            'name'                 => 'Parent DeleteMe',
            'first_name'           => 'Parent',
            'last_name'            => 'DeleteMe',
            'email'                => 'deleteme@parent.com',
            'role'                 => 'parent',
            'password'             => Hash::make('Secret123!'),
            'must_change_password' => false,
            'is_active'            => true,
        ]);

        $parent = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Parent',
            'last_name'  => 'DeleteMe',
            'email'      => 'deleteme@parent.com',
        ]);

        $student = Student::create([
            'student_number'    => '2026-9999',
            'first_name'        => 'KeepMe',
            'last_name'         => 'Child',
            'grade_level'       => 'Grade 3',
            'school_year_id'    => $schoolYear->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        $parent->students()->attach($student->id, ['relationship' => 'Mother']);

        // Check desktop & mobile delete button presence in Parents Registry view
        $viewResponse = $this->actingAs($admin)->get(route('admin.registration.index', ['tab' => 'parents']));
        $viewResponse->assertOk();
        $viewResponse->assertSee('btn-delete-parent');
        $viewResponse->assertSee(route('admin.parents.destroy', $parent->id));

        // Perform delete request
        $deleteResponse = $this->actingAs($admin)->delete(route('admin.parents.destroy', $parent->id));
        $deleteResponse->assertRedirect();
        $deleteResponse->assertSessionHas('success');

        // Parent and User record are removed
        $this->assertDatabaseMissing('parents', ['id' => $parent->id]);
        $this->assertDatabaseMissing('users', ['id' => $parentUser->id]);

        // Student-Parent link is detached
        $this->assertDatabaseMissing('parent_student', [
            'parent_id'  => $parent->id,
            'student_id' => $student->id,
        ]);

        // Student profile is kept intact!
        $this->assertDatabaseHas('students', ['id' => $student->id]);
        $this->assertEquals(0, $student->fresh()->parents()->count());
    }
}
