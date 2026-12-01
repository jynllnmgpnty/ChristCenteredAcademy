<?php

namespace Tests\Feature\Admin;

use App\Models\Discount;
use App\Models\FeeStructure;
use App\Models\InstallmentPolicy;
use App\Models\ParentRecord;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\Finance\FeeAssessmentManager;
use App\Services\Finance\InstallmentPlanManager;
use App\Services\Finance\LedgerReconciliationService;
use App\Services\Finance\PaymentPostingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PupilAccountingFileTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $schoolYear;
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'       => 'Finance Super Admin',
            'first_name' => 'Finance',
            'last_name'  => 'Officer',
            'email'      => 'finance@cca.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'admin',
            'admin_role' => 'super_admin',
            'is_active'  => true,
        ]);

        $this->schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $this->student = Student::create([
            'first_name'        => 'Juan',
            'last_name'         => 'Dela Cruz',
            'student_number'    => 'CCA-2026-0001',
            'grade_level'       => 'Grade 1',
            'payment_scheme'    => 'installment',
            'school_year_id'    => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);

        // Create standard Grade 1 fee structures matching client actual fees:
        // OSF (11,900) + TF (17,000) + Activity Fee (1,900) + Robotics (1,800) = 32,600
        FeeStructure::create([
            'name'           => 'Operational Service Fee (OSF)',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 11900.00,
            'fee_type'       => 'osf',
            'is_active'      => true,
        ]);

        FeeStructure::create([
            'name'           => 'Tuition Fee',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 17000.00,
            'fee_type'       => 'tuition',
            'is_active'      => true,
        ]);

        FeeStructure::create([
            'name'           => 'Activity Fee',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 1900.00,
            'fee_type'       => 'other',
            'is_active'      => true,
        ]);

        FeeStructure::create([
            'name'           => 'Robotics Fee',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 1800.00,
            'fee_type'       => 'other',
            'is_active'      => true,
        ]);
    }

    public function test_fee_assessment_and_20_percent_second_child_discount_application(): void
    {
        $manager = app(FeeAssessmentManager::class);

        // 1. Initial Assessment
        $summary = $manager->assessStudent($this->student, $this->schoolYear->id);
        $this->assertTrue($summary['success']);

        $totalAssessed = StudentFee::where('student_id', $this->student->id)->sum('total_amount');
        $this->assertEquals(32600.00, (float) $totalAssessed);

        // 2. Create and Apply 20% Second Child Discount on Tuition
        $discount = Discount::create([
            'name'                => '2nd Child Discount (20% on Tuition)',
            'code'                => 'SIBLING20',
            'type'                => 'percentage',
            'amount'              => 20.00,
            'applies_to_category' => 'Tuition',
            'school_year_id'      => $this->schoolYear->id,
            'is_combinable'       => true,
            'requires_approval'   => false,
            'is_active'           => true,
        ]);

        $applyRes = $manager->applyStudentDiscountPolicy($this->student, $discount, $this->schoolYear->id, $this->admin);
        $this->assertTrue($applyRes['success']);

        // 20% of 17,000 tuition = 3,400 deduction
        $this->assertEquals(3400.00, $applyRes['amount']);

        // Check recalculated net assessment: 32,600 - 3,400 = 29,200.00
        $tuitionFee = StudentFee::where('student_id', $this->student->id)
            ->whereHas('feeStructure', fn($q) => $q->where('fee_type', 'tuition'))
            ->first();

        $this->assertNotNull($tuitionFee);
        $this->assertEquals(3400.00, (float) $tuitionFee->discount_amount);
        $this->assertEquals(17000.00, (float) $tuitionFee->total_amount); // Gross amount
        $this->assertEquals(13600.00, (float) $tuitionFee->net_amount);   // Net after discount
        $this->assertEquals(13600.00, (float) $tuitionFee->balance);      // Outstanding balance
    }

    public function test_installment_policy_dynamic_reconciliation_exact_pennies(): void
    {
        InstallmentPolicy::create([
            'name'                   => 'Grade 1 Standard 10-Month Installment',
            'grade_level'            => 'Grade 1',
            'school_year_id'         => $this->schoolYear->id,
            'payment_scheme'         => 'installment',
            'downpayment_amount'     => 13800.00, // OSF + AF
            'number_of_installments' => 10,
            'frequency'              => 'monthly',
            'monthly_tuition_fee'    => 1880.00,
            'due_day_of_month'       => 15,
            'is_active'              => true,
        ]);

        $manager = app(FeeAssessmentManager::class);
        $manager->assessStudent($this->student, $this->schoolYear->id);

        $planManager = app(InstallmentPlanManager::class);
        $res = $planManager->syncPlanWithAssessments($this->student, $this->schoolYear->id);

        $this->assertTrue($res['success']);
        // 1 Downpayment + 10 monthly terms = 11 schedule entries
        $this->assertEquals(11, count($res['schedule']));

        // Sum of all installments must equal total net assessment
        $sumInstallments = array_sum(array_column($res['schedule'], 'expected_amount'));
        $this->assertEquals(32600.00, round($sumInstallments, 2));
    }

    public function test_pupil_accounting_file_ledger_reconciliation_with_multi_category_payments(): void
    {
        $manager = app(FeeAssessmentManager::class);
        $manager->assessStudent($this->student, $this->schoolYear->id);

        $posting = app(PaymentPostingService::class);

        // Payment 1: Downpayment (OSF 11,900 + Activity 1,900 = 13,800)
        $p1 = $posting->postPayment([
            'student_id'     => $this->student->id,
            'amount'         => 13800.00,
            'payment_date'   => '2026-08-05',
            'payment_method' => 'cash',
            'or_number'      => '9994',
            'period_label'   => 'Upon Enrollment',
            'allocations'    => [
                ['fee_category' => 'osf', 'amount' => 11900.00, 'period_label' => 'Upon Enrollment'],
                ['fee_category' => 'other', 'amount' => 1900.00, 'period_label' => 'Upon Enrollment'],
            ],
        ], $this->admin);

        // Payment 2: June/August Monthly installment (Tuition 1,700 + Robotics 180 = 1,880)
        $p2 = $posting->postPayment([
            'student_id'     => $this->student->id,
            'amount'         => 1880.00,
            'payment_date'   => '2026-08-25',
            'payment_method' => 'gcash',
            'or_number'      => '9995',
            'period_label'   => 'August Term',
            'allocations'    => [
                ['fee_category' => 'tuition', 'amount' => 1700.00, 'period_label' => 'August Term'],
                ['fee_category' => 'other', 'amount' => 180.00, 'period_label' => 'August Term'],
            ],
        ], $this->admin);

        $reconciliation = app(LedgerReconciliationService::class);
        $file = $reconciliation->getPupilAccountingFile($this->student, $this->schoolYear->id);

        $this->assertEquals(32600.00, $file['total_assessment']);
        $this->assertEquals(16920.00, $file['current_balance']);

        // Check running balance rows
        $this->assertCount(2, $file['ledger_rows']);
        $row1 = $file['ledger_rows'][0];
        $this->assertEquals('9994', $row1['or_number']);
        $this->assertEquals('11,900.00', $row1['osf']);
        $this->assertEquals('1,900.00', $row1['others']);
        $this->assertEquals(18800.00, $row1['balance_raw']); // 32,600 - 13,800 = 18,800

        $row2 = $file['ledger_rows'][1];
        $this->assertEquals('9995', $row2['or_number']);
        $this->assertEquals('1,700.00', $row2['tuition_fee']);
        $this->assertEquals('180.00', $row2['others']);
        $this->assertEquals(16920.00, $row2['balance_raw']); // 18,800 - 1,880 = 16,920
    }

    public function test_admin_can_view_pupil_accounting_file(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.students.accounting-file', $this->student));
        $response->assertStatus(200);
        $response->assertSee("Pupil's Accounting File", false);
        $response->assertSee('Dela Cruz, Juan');
        $response->assertSee('table-layout: fixed', false);
        $response->assertSee('width: 16%;">SIGNATURE</th>', false);
        $response->assertSee('border-right: 1.5px solid #000', false);
        $response->assertSee('grid-template-columns: minmax(0, 1fr) minmax(0, 1fr)', false);
        $response->assertSee('flex: 1 1 0%', false);
        $response->assertSee('grid-template-columns: minmax(0, 1fr) minmax(0, 1fr)', false);
        $response->assertSee('flex: 1 1 0%', false);
    }

    public function test_parent_portal_anti_idor_authorization_for_accounting_file(): void
    {
        $parentUser = User::create([
            'name'       => 'Maria Dela Cruz',
            'first_name' => 'Maria',
            'last_name'  => 'Dela Cruz',
            'email'      => 'maria@parent.com',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'parent',
            'is_active'  => true,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Maria',
            'last_name'  => 'Dela Cruz',
            'email'      => 'maria@parent.com',
        ]);

        // Link parent to student
        $parentRecord->students()->attach($this->student->id, ['relationship' => 'Mother']);

        // Another student not linked to this parent
        $unlinkedStudent = Student::create([
            'first_name'        => 'Pedro',
            'last_name'         => 'Penduko',
            'student_number'    => 'CCA-2026-0002',
            'grade_level'       => 'Grade 2',
            'payment_scheme'    => 'installment',
            'school_year_id'    => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);

        // 1. Authorized access to own child -> 200 OK
        $response = $this->actingAs($parentUser)->get(route('parent.children.accounting-file', $this->student));
        $response->assertStatus(200);
        $response->assertSee('Dela Cruz, Juan');
        $response->assertSee('table-layout: fixed', false);
        $response->assertSee('width: 16%;">SIGNATURE</th>', false);
        $response->assertSee('border-right: 1.5px solid #000', false);
        $response->assertSee('grid-template-columns: minmax(0, 1fr) minmax(0, 1fr)', false);
        $response->assertSee('flex: 1 1 0%', false);

        // 2. IDOR attempt to access unlinked child -> 403 Forbidden
        $unauthorizedResponse = $this->actingAs($parentUser)->get(route('parent.children.accounting-file', $unlinkedStudent));
        $unauthorizedResponse->assertStatus(403);
    }
}
