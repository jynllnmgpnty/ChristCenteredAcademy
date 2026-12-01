<?php

namespace Tests\Feature\Admin;

use Tests\TestCase;
use App\Models\User;
use App\Models\Student;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Mail\DualAccountActivationMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

class SisDualActivationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'System Admin',
            'first_name' => 'System',
            'last_name' => 'Admin',
            'email' => 'admin@ccalipacity.edu.ph',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function createSchoolYear(): SchoolYear
    {
        return SchoolYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date' => '2027-05-31',
            'is_active' => true,
        ]);
    }

    public function test_sis_student_creation_leaves_credentials_sent_at_null_and_redirects_to_hub(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        $response = $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Lucas',
            'last_name' => 'Garcia',
            'student_number' => 'STU-2026-0080',
            'grade_level' => 'Grade 1',
            'enrollment_status' => 'pending',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
            'guardian_name' => 'Elena Garcia',
            'guardian_email' => 'elena.garcia@gmail.com',
            'guardian_phone' => '09171234567',
            'guardian_relationship' => 'Mother',
        ]);

        $response->assertRedirect(route('admin.registration.index', ['search' => 'STU-2026-0080']));
        
        $student = Student::where('student_number', 'STU-2026-0080')->first();
        $this->assertNotNull($student);
        $this->assertNull($student->credentials_sent_at);
        $this->assertFalse($student->isActivated());
        $this->assertEquals('elena.garcia@gmail.com', $student->sis_guardian_email);

        // No mail should be sent on SIS creation; mail is decoupled until Hub activation
        Mail::assertNothingSent();
    }

    public function test_registration_hub_filters_by_grade_and_activation_status(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        // 1 pending student
        Student::create([
            'student_number' => '2026-0091',
            'first_name' => 'Marco',
            'last_name' => 'Reyes',
            'grade_level' => 'Grade 2',
            'enrollment_status' => 'pending',
            'payment_scheme' => 'installment',
            'guardian_email' => 'parent.reyes@gmail.com',
            'credentials_sent_at' => null,
            'school_year_id' => $sy->id,
        ]);

        // 1 activated student
        Student::create([
            'student_number' => '2026-0092',
            'first_name' => 'Sophia',
            'last_name' => 'Tan',
            'grade_level' => 'Grade 3',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'guardian_email' => 'parent.tan@gmail.com',
            'credentials_sent_at' => now(),
            'school_year_id' => $sy->id,
        ]);

        // Filter Pending Activation
        $resPending = $this->actingAs($admin)->get(route('admin.registration.index', ['activation_status' => 'pending']));
        $resPending->assertOk();
        $resPending->assertSee('2026-0091');
        $resPending->assertDontSee('2026-0092');

        // Filter Activated
        $resActivated = $this->actingAs($admin)->get(route('admin.registration.index', ['activation_status' => 'activated']));
        $resActivated->assertOk();
        $resActivated->assertSee('2026-0092');
        $resActivated->assertDontSee('2026-0091');
    }

    public function test_admin_can_activate_dual_credentials_from_sis_info(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        $student = Student::create([
            'student_number' => '2026-0095',
            'first_name' => 'Gabriel',
            'last_name' => 'Santos',
            'grade_level' => 'Grade 1',
            'enrollment_status' => 'pending',
            'payment_scheme' => 'installment',
            'guardian_name' => 'Maria Santos',
            'guardian_email' => 'maria.santos@gmail.com',
            'guardian_phone' => '09181234567',
            'guardian_relationship' => 'Mother',
            'credentials_sent_at' => null,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.registration.activate-dual'), [
            'student_id' => $student->id,
            'parent_selection' => 'from_sis',
            'relationship' => 'Mother',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $student->refresh();
        $this->assertNotNull($student->credentials_sent_at);
        $this->assertTrue($student->isActivated());
        $this->assertEquals('enrolled', $student->enrollment_status);

        // Verify Student User was created
        $studentUser = User::where('student_id_number', '2026-0095')->first();
        $this->assertNotNull($studentUser);
        $this->assertEquals('student', $studentUser->role);
        $this->assertNull($studentUser->email);
        $this->assertEquals('2026-0095', $studentUser->student_id_number);

        // Verify Parent was created and linked
        $parent = ParentRecord::where('email', 'maria.santos@gmail.com')->first();
        $this->assertNotNull($parent);
        $this->assertDatabaseHas('parent_student', [
            'student_id' => $student->id,
            'parent_id'  => $parent->id,
            'relationship' => 'Mother',
        ]);

        // Verify Parent User was created
        $parentUser = User::where('email', 'maria.santos@gmail.com')->first();
        $this->assertNotNull($parentUser);
        $this->assertEquals('parent', $parentUser->role);

        // Verify Dual Credentials Mail was sent to Parent's Gmail
        Mail::assertSent(DualAccountActivationMail::class, function ($mail) use ($student) {
            return $mail->hasTo('maria.santos@gmail.com') &&
                   $mail->student->id === $student->id &&
                   !empty($mail->studentPassword) &&
                   !empty($mail->studentLoginUrl) &&
                   !empty($mail->parentLoginUrl);
        });
    }

    public function test_admin_can_activate_dual_credentials_with_existing_parent(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        // Existing parent with user account
        $parentUser = User::create([
            'name' => 'Roberto Cruz',
            'first_name' => 'Roberto',
            'last_name' => 'Cruz',
            'email' => 'roberto.cruz@gmail.com',
            'password' => bcrypt('secret123'),
            'role' => 'parent',
            'is_active' => true,
        ]);

        $parent = ParentRecord::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Roberto',
            'last_name' => 'Cruz',
            'email' => 'roberto.cruz@gmail.com',
            'phone' => '09191234567',
        ]);

        $student = Student::create([
            'student_number' => '2026-0096',
            'first_name' => 'Mateo',
            'last_name' => 'Cruz',
            'grade_level' => 'Grade 4',
            'enrollment_status' => 'pending',
            'payment_scheme' => 'full_payment',
            'credentials_sent_at' => null,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.registration.activate-dual'), [
            'student_id' => $student->id,
            'parent_selection' => 'existing',
            'parent_id' => $parent->id,
            'relationship' => 'Father',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $student->refresh();
        $this->assertTrue($student->isActivated());

        // Verify linked
        $this->assertDatabaseHas('parent_student', [
            'student_id' => $student->id,
            'parent_id' => $parent->id,
            'relationship' => 'Father',
        ]);

        Mail::assertSent(DualAccountActivationMail::class, function ($mail) {
            return $mail->hasTo('roberto.cruz@gmail.com');
        });
    }

    public function test_admin_can_bulk_activate_students(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        $s1 = Student::create([
            'student_number' => '2026-0101',
            'first_name' => 'Child One',
            'last_name' => 'Test',
            'grade_level' => 'Grade 1',
            'enrollment_status' => 'pending',
            'payment_scheme' => 'installment',
            'guardian_name' => 'Parent One',
            'guardian_email' => 'parent.one@gmail.com',
            'guardian_relationship' => 'Mother',
            'credentials_sent_at' => null,
        ]);

        $s2 = Student::create([
            'student_number' => '2026-0102',
            'first_name' => 'Child Two',
            'last_name' => 'Test',
            'grade_level' => 'Grade 2',
            'enrollment_status' => 'pending',
            'payment_scheme' => 'installment',
            'guardian_name' => 'Parent Two',
            'guardian_email' => 'parent.two@gmail.com',
            'guardian_relationship' => 'Father',
            'credentials_sent_at' => null,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.registration.activate-dual-bulk'), [
            'student_ids' => [$s1->id, $s2->id],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertTrue($s1->fresh()->isActivated());
        $this->assertTrue($s2->fresh()->isActivated());

        Mail::assertSent(DualAccountActivationMail::class, 2);
    }
}
