<?php

namespace Tests\Feature\Admin;

use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\Finance\FeeAssessmentManager;
use App\Services\Finance\PaymentPostingService;
use App\Services\Finance\PaymentReversalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialPortalAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name'       => 'Cashier Admin',
            'first_name' => 'Cashier',
            'last_name'  => 'Admin',
            'email'      => 'cashier@cca.edu.ph',
            'password'   => bcrypt('password'),
            'role'       => 'admin',
            'is_active'  => true,
        ]);
    }

    private function setupTwoStudentFamilies(): array
    {
        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $fee = FeeStructure::create([
            'name'           => 'Tuition Fee',
            'grade_level'    => 'Grade 3',
            'school_year_id' => $sy->id,
            'amount'         => 17000.00,
            'fee_type'       => 'tuition',
        ]);

        // Family A: Parent A → Student A (Grade 3)
        $parentAUser = User::create([
            'name' => 'Parent A', 'first_name' => 'Parent', 'last_name' => 'A',
            'email' => 'parent-a@test.com', 'password' => bcrypt('pwd'), 'role' => 'parent', 'is_active' => true,
        ]);
        $parentA = ParentRecord::create([
            'user_id' => $parentAUser->id, 'first_name' => 'Parent', 'last_name' => 'A', 'email' => 'parent-a@test.com',
        ]);
        $studentA = Student::create([
            'student_number' => 'STU-A', 'first_name' => 'Student', 'last_name' => 'A',
            'grade_level' => 'Grade 3', 'enrollment_status' => 'enrolled', 'school_year_id' => $sy->id,
        ]);
        $parentA->students()->attach($studentA->id, ['relationship' => 'Father']);

        // Family B: Parent B → Student B (Grade 3)
        $parentBUser = User::create([
            'name' => 'Parent B', 'first_name' => 'Parent', 'last_name' => 'B',
            'email' => 'parent-b@test.com', 'password' => bcrypt('pwd'), 'role' => 'parent', 'is_active' => true,
        ]);
        $parentB = ParentRecord::create([
            'user_id' => $parentBUser->id, 'first_name' => 'Parent', 'last_name' => 'B', 'email' => 'parent-b@test.com',
        ]);
        $studentB = Student::create([
            'student_number' => 'STU-B', 'first_name' => 'Student', 'last_name' => 'B',
            'grade_level' => 'Grade 3', 'enrollment_status' => 'enrolled', 'school_year_id' => $sy->id,
        ]);
        $parentB->students()->attach($studentB->id, ['relationship' => 'Mother']);

        return [$sy, $parentAUser, $studentA, $parentBUser, $studentB, $fee];
    }

    public function test_parent_can_only_see_their_own_childs_payment_page(): void
    {
        [$sy, $parentAUser, $studentA, $parentBUser, $studentB] = $this->setupTwoStudentFamilies();

        // Parent A accessing their own child — allowed
        $response = $this->actingAs($parentAUser)->get(route('parent.payments.index', ['student_id' => $studentA->id]));
        $response->assertStatus(200);

        // Parent A trying to access Family B's child — must be blocked (403)
        $response = $this->actingAs($parentAUser)->get(route('parent.payments.index', ['student_id' => $studentB->id]));
        $response->assertStatus(403);
    }

    public function test_student_portal_scoped_strictly_to_own_profile(): void
    {
        $sy = SchoolYear::create([
            'name' => '2026-2027', 'start_date' => '2026-08-01', 'end_date' => '2027-05-31', 'is_current' => true,
        ]);

        $userA = User::create([
            'name' => 'Student A', 'first_name' => 'Student', 'last_name' => 'A',
            'email' => 'student-a@cca.edu.ph', 'password' => bcrypt('pwd'), 'role' => 'student', 'is_active' => true,
        ]);
        Student::create([
            'user_id' => $userA->id, 'student_number' => 'STU-001', 'first_name' => 'Student', 'last_name' => 'A',
            'grade_level' => 'Grade 5', 'enrollment_status' => 'enrolled', 'school_year_id' => $sy->id,
        ]);

        $userB = User::create([
            'name' => 'Student B', 'first_name' => 'Student', 'last_name' => 'B',
            'email' => 'student-b@cca.edu.ph', 'password' => bcrypt('pwd'), 'role' => 'student', 'is_active' => true,
        ]);
        Student::create([
            'user_id' => $userB->id, 'student_number' => 'STU-002', 'first_name' => 'Student', 'last_name' => 'B',
            'grade_level' => 'Grade 5', 'enrollment_status' => 'enrolled', 'school_year_id' => $sy->id,
        ]);

        // Student A can view their own payments page
        $respA = $this->actingAs($userA)->get(route('student.payments.index'));
        $respA->assertStatus(200);
        $respA->assertSee('Student A');
        // Student A's page must NOT reveal Student B's data
        $respA->assertDontSee('Student B');
    }

    public function test_void_requires_admin_authorization(): void
    {
        $admin = $this->createAdmin();
        [$sy, $parentAUser, $studentA,,, $fee] = $this->setupTwoStudentFamilies();

        app(FeeAssessmentManager::class)->assessStudent($studentA, $sy->id);

        $studentFee = StudentFee::where('student_id', $studentA->id)->first();
        $postingService = app(PaymentPostingService::class);
        $payment = $postingService->postPayment([
            'student_id'     => $studentA->id,
            'student_fee_id' => $studentFee->id,
            'amount'         => 3000.00,
            'payment_date'   => '2026-06-10',
            'payment_method' => 'cash',
            'or_number'      => '9600',
        ], $admin);

        // Parent cannot void a payment (not an admin) — middleware returns 403 for non-admins
        $response = $this->actingAs($parentAUser)->delete(route('admin.payments.destroy', $payment));
        $response->assertForbidden();

        // Admin can void with reason
        $response = $this->actingAs($admin)->delete(route('admin.payments.destroy', $payment), [
            'reason' => 'Test void authorization check',
        ]);
        $response->assertRedirect(route('admin.payments.index'));

        $this->assertDatabaseHas('payments', [
            'id'     => $payment->id,
            'status' => 'voided',
        ]);
    }

    public function test_voided_payment_is_excluded_from_posted_collections(): void
    {
        $admin = $this->createAdmin();
        [$sy, , $studentA,,, $fee] = $this->setupTwoStudentFamilies();

        app(FeeAssessmentManager::class)->assessStudent($studentA, $sy->id);
        $studentFee = StudentFee::where('student_id', $studentA->id)->first();
        $postingService = app(PaymentPostingService::class);

        $p1 = $postingService->postPayment([
            'student_id'     => $studentA->id,
            'student_fee_id' => $studentFee->id,
            'amount'         => 5000.00,
            'payment_date'   => '2026-06-10',
            'payment_method' => 'cash',
            'or_number'      => '9700',
        ], $admin);

        $p2 = $postingService->postPayment([
            'student_id'     => $studentA->id,
            'student_fee_id' => $studentFee->id,
            'amount'         => 3000.00,
            'payment_date'   => '2026-07-15',
            'payment_method' => 'gcash',
            'or_number'      => '9701',
        ], $admin);

        // Void the first payment
        app(PaymentReversalService::class)->voidPayment($p1, $admin, 'Test void exclusion');

        // Only the second posted payment should appear in collections
        $postedTotal = Payment::posted()->where('student_id', $studentA->id)->sum('amount');
        $this->assertEquals(3000.00, (float) $postedTotal);

        // Voided payment is traceable
        $this->assertDatabaseHas('payments', [
            'id'     => $p1->id,
            'status' => 'voided',
        ]);
    }
}
