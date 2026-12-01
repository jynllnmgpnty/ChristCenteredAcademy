<?php

namespace Tests\Feature\Admin;

use App\Models\FeeStructure;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\Finance\HistoricalFinancialImportService;
use App\Services\Finance\LedgerReconciliationService;
use App\Services\Finance\PaymentPostingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoricalFinancialImportTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name'       => 'Finance Super Admin',
            'first_name' => 'Finance',
            'last_name'  => 'Admin',
            'email'      => 'finance@cca.edu.ph',
            'password'   => bcrypt('password'),
            'role'       => 'admin',
            'admin_role' => 'super_admin',
            'is_active'  => true,
        ]);
    }

    private function setupHistoricalStudent(): array
    {
        $sy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $student = Student::create([
            'student_number'    => '25-005',
            'first_name'        => 'Maxine Eliz',
            'last_name'         => 'Siman',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $sy->id,
            'enrollment_status' => 'enrolled',
        ]);

        return compact('sy', 'student');
    }

    public function test_dry_run_reconciliation_matches_source_balance(): void
    {
        $admin = $this->createAdmin();
        $data = $this->setupHistoricalStudent();
        $service = app(HistoricalFinancialImportService::class);

        // Digitized from Page 1 of scanned Pupil Accounting File
        // Maxine Eliz Siman: Total Assessment ₱32,600 (TF: 17k, OSF: 11.9k, AF: 1.9k, Rob: 1.8k)
        // Payments: OR 9493 (₱5,600), OR 9573 (₱1,880). Total Paid: ₱7,480.
        // Balance on sheet: ₱25,120.00
        $batch = [
            [
                'student_number' => '25-005',
                'name'           => 'Siman, Maxine Eliz',
                'tuition_fee'    => 17000.00,
                'osf'            => 11900.00,
                'activity_fee'   => 1900.00,
                'robotics_fee'   => 1800.00,
                'source_balance' => 25120.00,
                'payments'       => [
                    [
                        'or_number'     => '9493',
                        'date'          => '2026-05-21',
                        'amount'        => 5600.00,
                        'alloc_osf'     => 5000.00,
                        'alloc_other'   => 600.00,
                        'method'        => 'cash',
                    ],
                    [
                        'or_number'     => '9573',
                        'date'          => '2026-06-17',
                        'amount'        => 1880.00,
                        'alloc_tuition' => 1700.00,
                        'alloc_other'   => 180.00,
                        'method'        => 'cash',
                    ],
                ],
            ]
        ];

        $report = $service->processBatch($batch, $data['sy']->id, $admin, dryRun: true);

        $this->assertTrue($report['dry_run']);
        $this->assertEquals(1, $report['matched_students']);
        $this->assertEquals(0, $report['unmatched_students']);
        $this->assertEquals(32600.00, $report['total_assessed']);
        $this->assertEquals(7480.00, $report['total_payments']);
        $this->assertCount(0, $report['discrepancies']);
        $this->assertTrue($report['reconciled_items'][0]['is_reconciled']);
        $this->assertEquals(25120.00, $report['reconciled_items'][0]['computed_balance']);

        // Verify dry-run did NOT touch DB
        $this->assertEquals(0, StudentFee::count());
        $this->assertEquals(0, Payment::count());
    }

    public function test_discrepancy_flagged_when_source_balance_mismatches_ledger(): void
    {
        $admin = $this->createAdmin();
        $data = $this->setupHistoricalStudent();
        $service = app(HistoricalFinancialImportService::class);

        // Intentional source balance error (claims ₱20,000 instead of ₱25,120)
        $batch = [
            [
                'student_number' => '25-005',
                'name'           => 'Siman, Maxine Eliz',
                'tuition_fee'    => 17000.00,
                'osf'            => 11900.00,
                'activity_fee'   => 1900.00,
                'robotics_fee'   => 1800.00,
                'source_balance' => 20000.00, // Discrepancy!
                'payments'       => [
                    [
                        'or_number' => '9493',
                        'date'      => '2026-05-21',
                        'amount'    => 5600.00,
                        'method'    => 'cash',
                    ],
                    [
                        'or_number' => '9573',
                        'date'      => '2026-06-17',
                        'amount'    => 1880.00,
                        'method'    => 'cash',
                    ],
                ],
            ]
        ];

        $report = $service->processBatch($batch, $data['sy']->id, $admin, dryRun: true);

        $this->assertCount(1, $report['discrepancies']);
        $this->assertFalse($report['reconciled_items'][0]['is_reconciled']);
        $this->assertEquals(5120.00, $report['discrepancies'][0]['variance']);
    }

    public function test_duplicate_or_numbers_flagged_in_batch(): void
    {
        $admin = $this->createAdmin();
        $data = $this->setupHistoricalStudent();
        $service = app(HistoricalFinancialImportService::class);

        $batch = [
            [
                'student_number' => '25-005',
                'name'           => 'Siman, Maxine Eliz',
                'tuition_fee'    => 17000.00,
                'osf'            => 11900.00,
                'payments'       => [
                    ['or_number' => '9493', 'date' => '2026-05-21', 'amount' => 5000.00],
                    ['or_number' => '9493', 'date' => '2026-06-17', 'amount' => 1700.00], // Duplicate OR!
                ],
            ]
        ];

        $report = $service->processBatch($batch, $data['sy']->id, $admin, dryRun: true);

        $this->assertGreaterThan(0, count($report['discrepancies']));
        $this->assertStringContainsString('Duplicate OR #9493', $report['discrepancies'][0]['message']);
    }

    public function test_commit_creates_assessments_and_posts_payments_atomically(): void
    {
        $admin = $this->createAdmin();
        $data = $this->setupHistoricalStudent();
        $service = app(HistoricalFinancialImportService::class);
        $ledgerService = app(LedgerReconciliationService::class);

        $batch = [
            [
                'student_number'  => '25-005',
                'name'            => 'Siman, Maxine Eliz',
                'tuition_fee'     => 17000.00,
                'osf'             => 11900.00,
                'activity_fee'    => 1900.00,
                'robotics_fee'    => 1800.00,
                'discount_amount' => 750.00,
                'discount_type'   => 'early_bird',
                'discount_reason' => 'Paid on or before May 29',
                'source_balance'  => 24370.00, // 32600 - 750 - 7480 = 24370
                'payments'        => [
                    [
                        'or_number'     => 'HIST-9493',
                        'date'          => '2026-05-21',
                        'amount'        => 5600.00,
                        'alloc_osf'     => 5000.00,
                        'alloc_other'   => 600.00,
                        'method'        => 'cash',
                    ],
                    [
                        'or_number'     => 'HIST-9573',
                        'date'          => '2026-06-17',
                        'amount'        => 1880.00,
                        'alloc_tuition' => 1700.00,
                        'alloc_other'   => 180.00,
                        'method'        => 'cash',
                    ],
                ],
            ]
        ];

        $report = $service->processBatch($batch, $data['sy']->id, $admin, dryRun: false);

        $this->assertFalse($report['dry_run']);
        $this->assertCount(0, $report['discrepancies']);

        // Verify DB records created
        $studentFees = StudentFee::where('student_id', $data['student']->id)->get();
        $this->assertGreaterThanOrEqual(2, $studentFees->count());

        $payments = Payment::where('student_id', $data['student']->id)->get();
        $this->assertCount(2, $payments);
        $this->assertEquals(7480.00, (float) $payments->sum('amount'));

        // Check authoritative ledger
        $ledger = $ledgerService->getStudentLedger($data['student'], $data['sy']->id);
        $this->assertEquals(31850.00, (float) $ledger['total_net_assessed']); // 32600 - 750
        $this->assertEquals(7480.00, (float) $ledger['total_posted_paid']);
        $this->assertEquals(24370.00, (float) $ledger['outstanding_balance']);
    }

    public function test_admin_can_access_historical_import_form(): void
    {
        $admin = $this->createAdmin();
        $this->setupHistoricalStudent();

        $response = $this->actingAs($admin)->get(route('admin.billing.historical-import'));
        $response->assertStatus(200);
        $response->assertSee('Controlled Historical Accounting File Ingestion');
    }

    public function test_admin_can_process_historical_import_via_web_upload(): void
    {
        $admin = $this->createAdmin();
        $data = $this->setupHistoricalStudent();

        $jsonContent = json_encode([
            [
                'student_number' => '25-005',
                'name'           => 'Siman, Maxine Eliz',
                'tuition_fee'    => 17000.00,
                'osf'            => 11900.00,
                'source_balance' => 28900.00,
                'payments'       => [],
            ]
        ]);

        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('accounting.json', $jsonContent);

        $response = $this->actingAs($admin)->post(route('admin.billing.historical-import.process'), [
            'school_year_id' => $data['sy']->id,
            'file'           => $file,
            'action'         => 'preview',
        ]);

        $response->assertStatus(200);
        $response->assertSee('Reconciliation Report');
        $response->assertSee('Siman, Maxine Eliz');
    }
}
