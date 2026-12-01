<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Student;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;

class StudentPaymentSchemeTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_admin_can_register_student_with_full_payment_scheme(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        $response = $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Carlos',
            'middle_name' => 'M',
            'last_name' => 'Yulo',
            'student_number' => 'STU-2026-0001',
            'lrn' => '102938475601',
            'grade_level' => 'Grade 7',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'full_payment',
            'school_year_id' => $sy->id,
            'date_enrolled' => '2026-06-15',
        ]);

        $response->assertRedirect(route('admin.registration.index', ['search' => 'STU-2026-0001']));
        $this->assertDatabaseHas('students', [
            'student_number' => 'STU-2026-0001',
            'payment_scheme' => 'full_payment',
        ]);

        $student = Student::where('student_number', 'STU-2026-0001')->first();
        $this->assertTrue($student->isFullPayment());
        $this->assertFalse($student->isInstallment());
        $this->assertEquals('Full Payment Plan', $student->payment_scheme_label);
    }

    public function test_admin_can_register_student_with_installment_scheme(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        $response = $this->actingAs($admin)->post(route('admin.students.store'), [
            'first_name' => 'Maria',
            'middle_name' => 'A',
            'last_name' => 'Santos',
            'student_number' => 'STU-2026-0002',
            'lrn' => '102938475602',
            'grade_level' => 'Grade 8',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
            'date_enrolled' => '2026-06-15',
        ]);

        $response->assertRedirect(route('admin.registration.index', ['search' => 'STU-2026-0002']));
        $this->assertDatabaseHas('students', [
            'student_number' => 'STU-2026-0002',
            'payment_scheme' => 'installment',
        ]);

        $student = Student::where('student_number', 'STU-2026-0002')->first();
        $this->assertTrue($student->isInstallment());
        $this->assertFalse($student->isFullPayment());
        $this->assertStringContainsString('Installment Plan', $student->payment_scheme_label);
    }

    public function test_admin_can_update_student_payment_scheme(): void
    {
        $admin = $this->createAdmin();
        $sy = $this->createSchoolYear();

        $student = Student::create([
            'student_number' => 'STU-2026-0003',
            'first_name' => 'Alex',
            'last_name' => 'Eala',
            'grade_level' => 'Grade 9',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
            'school_year_id' => $sy->id,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.students.update', $student), [
            'first_name' => 'Alex',
            'last_name' => 'Eala',
            'student_number' => 'STU-2026-0003',
            'grade_level' => 'Grade 9',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'full_payment',
            'school_year_id' => $sy->id,
        ]);

        $response->assertRedirect(route('admin.students.show', $student));
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'payment_scheme' => 'full_payment',
        ]);
    }

    public function test_admin_index_filters_students_by_payment_scheme(): void
    {
        $admin = $this->createAdmin();

        $studentFull = Student::create([
            'student_number' => 'STU-FULL-01',
            'first_name' => 'Fullpayer',
            'last_name' => 'Student',
            'grade_level' => 'Grade 10',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'full_payment',
        ]);

        $studentInst = Student::create([
            'student_number' => 'STU-INST-01',
            'first_name' => 'Monthly',
            'last_name' => 'Student',
            'grade_level' => 'Grade 10',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
        ]);

        // Filter full payment
        $responseFull = $this->actingAs($admin)->get(route('admin.students.index', ['payment_scheme' => 'full_payment']));
        $responseFull->assertStatus(200);
        $responseFull->assertSee('Student, Fullpayer');
        $responseFull->assertDontSee('Student, Monthly');

        // Filter installment
        $responseInst = $this->actingAs($admin)->get(route('admin.students.index', ['payment_scheme' => 'installment']));
        $responseInst->assertStatus(200);
        $responseInst->assertSee('Student, Monthly');
        $responseInst->assertDontSee('Student, Fullpayer');
    }

    public function test_admin_show_page_displays_payment_scheme(): void
    {
        $admin = $this->createAdmin();

        $student = Student::create([
            'student_number' => 'STU-SHOW-01',
            'first_name' => 'Show',
            'last_name' => 'Tester',
            'grade_level' => 'Grade 11',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'full_payment',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.students.show', $student));
        $response->assertStatus(200);
        $response->assertSee('PAYMENT PLAN');
        $response->assertSee('Full Payment Plan');
    }

    public function test_parent_portal_displays_payment_scheme(): void
    {
        $parentUser = User::create([
            'name' => 'Parent User',
            'first_name' => 'Parent',
            'last_name' => 'User',
            'email' => 'parent@test.com',
            'password' => bcrypt('password'),
            'role' => 'parent',
            'is_active' => true,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Parent',
            'last_name' => 'User',
            'email' => 'parent@test.com',
        ]);

        $student = Student::create([
            'student_number' => 'STU-PARENT-01',
            'first_name' => 'Child',
            'last_name' => 'One',
            'grade_level' => 'Grade 5',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'full_payment',
        ]);

        $parentRecord->students()->attach($student->id, ['relationship' => 'Mother']);

        // Test Parent Dashboard
        $responseDashboard = $this->actingAs($parentUser)->get(route('parent.dashboard'));
        $responseDashboard->assertStatus(200);
        $responseDashboard->assertSee('Full Payment Plan');

        // Test Parent Payments Page
        $responsePayments = $this->actingAs($parentUser)->get(route('parent.payments.index'));
        $responsePayments->assertStatus(200);
        $responsePayments->assertSee('Full Payment Plan');
        $responsePayments->assertSee('Full Payment Plan Enrolled');
    }

    public function test_student_portal_displays_payment_scheme(): void
    {
        $studentUser = User::create([
            'name' => 'Enrolled Student',
            'first_name' => 'Enrolled',
            'last_name' => 'Student',
            'email' => 'enrolled@ccalipacity.edu.ph',
            'password' => bcrypt('password'),
            'role' => 'student',
            'is_active' => true,
        ]);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'student_number' => 'STU-STUDENT-01',
            'first_name' => 'Enrolled',
            'last_name' => 'Student',
            'grade_level' => 'Grade 6',
            'enrollment_status' => 'enrolled',
            'payment_scheme' => 'installment',
        ]);

        // Test Student Dashboard (Payment scheme details moved off hero)
        $responseDashboard = $this->actingAs($studentUser)->get(route('student.dashboard'));
        $responseDashboard->assertStatus(200);
        $responseDashboard->assertDontSee('Payment Scheme');

        // Test Student Payments Page (Payment scheme is shown on Payments Page)
        $responsePayments = $this->actingAs($studentUser)->get(route('student.payments.index'));
        $responsePayments->assertStatus(200);
        $responsePayments->assertSee('Payment Plan: Installment Plan (10 Monthly Terms)');
        $responsePayments->assertSee('Installment Schedule');
    }
}
