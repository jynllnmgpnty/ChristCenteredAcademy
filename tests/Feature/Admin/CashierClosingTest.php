<?php

namespace Tests\Feature\Admin;

use App\Models\CashierClosing;
use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\Finance\PaymentPostingService;
use App\Services\Finance\PaymentReversalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashierClosingTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $name = 'Cashier User', string $email = 'cashier@cca.edu.ph'): User
    {
        return User::create([
            'name'       => $name,
            'first_name' => explode(' ', $name)[0] ?? 'Cashier',
            'last_name'  => explode(' ', $name)[1] ?? 'User',
            'email'      => $email,
            'password'   => bcrypt('password'),
            'role'       => 'admin',
            'admin_role' => 'super_admin',
            'is_active'  => true,
        ]);
    }

    private function setupAcademicData(): array
    {
        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $student = Student::create([
            'student_number' => 'CCA-2026-0001',
            'first_name'     => 'Juan',
            'last_name'      => 'Dela Cruz',
            'grade_level'        => 'Grade 1',
            'school_year_id'     => $sy->id,
            'enrollment_status'  => 'enrolled',
        ]);

        $feeStructure = FeeStructure::create([
            'name'           => 'Tuition Fee - Grade 1',
            'grade_level'    => 'Grade 1',
            'school_year_id' => $sy->id,
            'amount'         => 15000.00,
            'fee_type'       => 'tuition',
        ]);

        $studentFee = StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $feeStructure->id,
            'school_year_id'   => $sy->id,
            'total_amount'     => 15000.00,
            'amount_paid'      => 0.00,
            'balance'          => 15000.00,
            'status'           => 'unpaid',
        ]);

        return compact('sy', 'student', 'feeStructure', 'studentFee');
    }

    public function test_cashier_can_open_daily_closing_form(): void
    {
        $admin = $this->createAdmin();
        $data = $this->setupAcademicData();

        // Post a cash payment
        $postingService = app(PaymentPostingService::class);
        $postingService->postPayment([
            'student_id'     => $data['student']->id,
            'amount'         => 2000.00,
            'payment_date'   => today()->toDateString(),
            'payment_method' => 'cash',
            'or_number'      => 'OR-1001',
            'allocations'    => [
                ['student_fee_id' => $data['studentFee']->id, 'amount' => 2000.00],
            ],
        ], $admin);

        $response = $this->actingAs($admin)->get(route('admin.cashier.create'));

        $response->assertStatus(200);
        $response->assertSee('Daily Closing Report');
        $response->assertSee('2,000.00');
    }

    public function test_cashier_can_submit_closing_with_zero_variance(): void
    {
        $admin = $this->createAdmin();
        $data = $this->setupAcademicData();

        // Post cash payment ₱3,000
        $postingService = app(PaymentPostingService::class);
        $postingService->postPayment([
            'student_id'     => $data['student']->id,
            'amount'         => 3000.00,
            'payment_date'   => today()->toDateString(),
            'payment_method' => 'cash',
            'or_number'      => 'OR-1002',
            'allocations'    => [
                ['student_fee_id' => $data['studentFee']->id, 'amount' => 3000.00],
            ],
        ], $admin);

        // Opening float: 1000, Actual cash: 4000 => variance = 0
        $postData = [
            'closing_date'        => today()->toDateString(),
            'school_year_id'      => $data['sy']->id,
            'opening_float'       => 1000.00,
            'actual_cash_counted' => 4000.00,
            'notes'               => 'Balanced end of day',
            'denominations'       => [
                ['denomination' => '1000', 'quantity' => 4],
            ],
        ];

        $response = $this->actingAs($admin)->post(route('admin.cashier.store'), $postData);

        $closing = CashierClosing::first();
        $this->assertNotNull($closing);
        $this->assertEquals(CashierClosing::STATUS_PENDING, $closing->status);
        $this->assertEquals(0.00, (float) $closing->cash_variance);
        $this->assertEquals(3000.00, (float) $closing->cash_collections);
        $this->assertEquals(4000.00, (float) $closing->actual_cash_counted);

        $response->assertRedirect(route('admin.cashier.show', $closing));
    }

    public function test_cashier_closing_with_cash_variance_flagged_as_discrepant(): void
    {
        $admin = $this->createAdmin();
        $data = $this->setupAcademicData();

        // Post cash payment ₱3,000
        $postingService = app(PaymentPostingService::class);
        $postingService->postPayment([
            'student_id'     => $data['student']->id,
            'amount'         => 3000.00,
            'payment_date'   => today()->toDateString(),
            'payment_method' => 'cash',
            'or_number'      => 'OR-1003',
            'allocations'    => [
                ['student_fee_id' => $data['studentFee']->id, 'amount' => 3000.00],
            ],
        ], $admin);

        // Opening float: 1000, Actual cash: 3800 => shortage of 200
        $postData = [
            'closing_date'        => today()->toDateString(),
            'school_year_id'      => $data['sy']->id,
            'opening_float'       => 1000.00,
            'actual_cash_counted' => 3800.00,
            'notes'               => 'Discrepancy: Short ₱200 in register',
        ];

        $response = $this->actingAs($admin)->post(route('admin.cashier.store'), $postData);

        $closing = CashierClosing::first();
        $this->assertNotNull($closing);
        $this->assertEquals(CashierClosing::STATUS_DISCREPANT, $closing->status);
        $this->assertEquals(-200.00, (float) $closing->cash_variance);

        $response->assertRedirect(route('admin.cashier.show', $closing));
    }

    public function test_supervisor_can_approve_closing(): void
    {
        $cashier = $this->createAdmin('Cashier Jane', 'jane@cca.edu.ph');
        $supervisor = $this->createAdmin('Supervisor Boss', 'boss@cca.edu.ph');
        $data = $this->setupAcademicData();

        $closing = CashierClosing::create([
            'cashier_id'          => $cashier->id,
            'school_year_id'      => $data['sy']->id,
            'closing_date'        => today()->toDateString(),
            'opening_float'       => 1000.00,
            'gross_collections'   => 2000.00,
            'cash_collections'    => 2000.00,
            'actual_cash_counted' => 3000.00,
            'cash_variance'       => 0.00,
            'status'              => CashierClosing::STATUS_PENDING,
        ]);

        $response = $this->actingAs($supervisor)->post(route('admin.cashier.approve', $closing));

        $closing->refresh();
        $this->assertEquals(CashierClosing::STATUS_APPROVED, $closing->status);
        $this->assertEquals($supervisor->id, $closing->approved_by);
        $this->assertNotNull($closing->approved_at);

        $response->assertRedirect(route('admin.cashier.show', $closing));
    }

    public function test_cashier_cannot_approve_own_closing(): void
    {
        $cashier = $this->createAdmin('Cashier Self', 'self@cca.edu.ph');
        $data = $this->setupAcademicData();

        $closing = CashierClosing::create([
            'cashier_id'          => $cashier->id,
            'school_year_id'      => $data['sy']->id,
            'closing_date'        => today()->toDateString(),
            'opening_float'       => 1000.00,
            'gross_collections'   => 2000.00,
            'cash_collections'    => 2000.00,
            'actual_cash_counted' => 3000.00,
            'cash_variance'       => 0.00,
            'status'              => CashierClosing::STATUS_PENDING,
        ]);

        $response = $this->actingAs($cashier)->post(route('admin.cashier.approve', $closing));

        $closing->refresh();
        $this->assertEquals(CashierClosing::STATUS_PENDING, $closing->status);
        $response->assertSessionHasErrors(['approve']);
    }

    public function test_voided_payments_excluded_from_cashier_closing_totals(): void
    {
        $admin = $this->createAdmin();
        $data = $this->setupAcademicData();

        $postingService = app(PaymentPostingService::class);
        $reversalService = app(PaymentReversalService::class);

        // Payment 1: Valid ₱1,500 cash
        $postingService->postPayment([
            'student_id'     => $data['student']->id,
            'amount'         => 1500.00,
            'payment_date'   => today()->toDateString(),
            'payment_method' => 'cash',
            'or_number'      => 'OR-VALID',
            'allocations'    => [
                ['student_fee_id' => $data['studentFee']->id, 'amount' => 1500.00],
            ],
        ], $admin);

        // Payment 2: Voided ₱5,000 cash
        $payment2 = $postingService->postPayment([
            'student_id'     => $data['student']->id,
            'amount'         => 5000.00,
            'payment_date'   => today()->toDateString(),
            'payment_method' => 'cash',
            'or_number'      => 'OR-VOIDME',
            'allocations'    => [
                ['student_fee_id' => $data['studentFee']->id, 'amount' => 5000.00],
            ],
        ], $admin);

        $reversalService->voidPayment($payment2, $admin, 'Duplicate entry by cashier');

        // Check create form
        $response = $this->actingAs($admin)->get(route('admin.cashier.create'));
        $response->assertStatus(200);

        // Must display 1,500.00 and NOT 6,500.00
        $response->assertViewHas('grossCollections', 1500.00);
        $response->assertViewHas('cashCollections', 1500.00);

        // Post closing with opening float 500 and counted 2000 (500 + 1500 = 2000)
        $this->actingAs($admin)->post(route('admin.cashier.store'), [
            'closing_date'        => today()->toDateString(),
            'school_year_id'      => $data['sy']->id,
            'opening_float'       => 500.00,
            'actual_cash_counted' => 2000.00,
        ]);

        $closing = CashierClosing::first();
        $this->assertEquals(1500.00, (float) $closing->gross_collections);
        $this->assertEquals(1500.00, (float) $closing->cash_collections);
        $this->assertEquals(0.00, (float) $closing->cash_variance);
        $this->assertEquals(CashierClosing::STATUS_PENDING, $closing->status);
    }
}
