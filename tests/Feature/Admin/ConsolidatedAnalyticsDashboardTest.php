<?php

namespace Tests\Feature\Admin;

use App\Models\Classroom;
use App\Models\Discount;
use App\Models\Enrollment;
use App\Models\Feedback;
use App\Models\FeeStructure;
use App\Models\InstallmentPolicy;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\Analytics\RoomExpansionService;
use Database\Seeders\EnrollmentHistoryAnalyticsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsolidatedAnalyticsDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::create([
            'name' => 'Analytics Admin',
            'email' => 'analytics-admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);

        $this->seed(EnrollmentHistoryAnalyticsSeeder::class);

        foreach (RoomExpansionService::GRADES as $idx => $grade) {
            Classroom::create([
                'room_number' => 'Room 10' . ($idx + 1),
                'building' => 'Main Academic Wing',
                'grade_level' => $grade,
                'capacity' => $grade === 'Kinder' ? 25 : 30,
                'status' => 'active',
            ]);
        }

        SchoolYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date' => '2027-03-31',
            'is_current' => true,
        ]);
    }

    public function test_consolidated_analytics_dashboard_renders_successfully(): void
    {
        Student::create([
            'student_number' => 'STU-2026-0001',
            'first_name' => 'Dylan',
            'last_name' => 'Baldivino',
            'grade_level' => 'Grade 3',
            'enrollment_status' => 'pending',
            'gender' => 'male',
        ]);
        Student::create([
            'student_number' => 'STU-2026-0002',
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'grade_level' => 'Grade 2',
            'enrollment_status' => 'enrolled',
            'gender' => 'female',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.analytics.index'));

        $response->assertStatus(200);
        $response->assertSee('Analytics Dashboard');
        $response->assertSee('Descriptive Analytics');
        $response->assertSee('Predictive Analytics');
        $response->assertSee('Prescriptive Analytics');
        $response->assertSee('Facility &amp; Capacity Planning Console', false);
        $response->assertSee('EXPORT CSV');
        $response->assertSee('Census Baseline Students');
        $response->assertSee('Officially Enrolled');
        $response->assertSee('Pending Receivables');
        $response->assertSee('Parent Satisfaction');

        // Verify Campus Classroom Inventory card links to Room Expansion & Facility Analytics
        $response->assertSee('Campus Classroom Inventory');
        $response->assertSee('btn-card-arrow');
        $response->assertSee(route('admin.analytics.room-expansion'));

        // Verify Group 4 sidebar navigation strictly renders the 2 consolidated items
        $response->assertSee(route('admin.analytics.index'));
        $response->assertSee(route('admin.analytics.enrollment-history'));
        $response->assertSee('Analytics Dashboard');
        $response->assertSee('Enrollment History & Models', false);
    }

    public function test_consolidated_analytics_dashboard_renders_with_parent_feedback(): void
    {
        $parent = \App\Models\ParentRecord::create([
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria@example.com',
            'phone' => '09123456789',
        ]);

        \App\Models\Feedback::create([
            'parent_id' => $parent->id,
            'category' => 'Academics',
            'subject' => 'Great Teachers',
            'message' => 'The teachers are very patient and wonderful.',
            'rating' => 5,
            'status' => 'reviewed',
        ]);

        \App\Models\Feedback::create([
            'parent_id' => $parent->id,
            'category' => 'Facilities',
            'subject' => 'Classroom Aircon',
            'message' => 'The classroom aircon is a bit noisy.',
            'rating' => 3,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.analytics.index'));

        $response->assertStatus(200);
        $response->assertSee('Category Sentiment');
        $response->assertSee('Academics');
        $response->assertSee('Facilities');
        $response->assertSee('recorded submissions');
    }

    public function test_analytics_csv_export_streams_csv_file(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.analytics.export'));

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type') ?? '');
        $this->assertStringContainsString('cca_analytics_summary_', $response->headers->get('Content-Disposition') ?? '');
    }

    public function test_non_admin_cannot_access_analytics_dashboard(): void
    {
        $studentUser = User::create([
            'name' => 'Student User',
            'email' => 'student@example.com',
            'password' => bcrypt('password'),
            'role' => 'student',
            'is_active' => true,
        ]);

        $response = $this->actingAs($studentUser)->get(route('admin.analytics.index'));
        $response->assertStatus(403);
    }

    public function test_analytics_dashboard_scopes_enrollments_to_active_academic_year_by_default(): void
    {
        $syPast = SchoolYear::create([
            'name' => '2022-2023',
            'start_date' => '2022-06-01',
            'end_date' => '2023-03-31',
            'is_current' => false,
        ]);
        $syActive = SchoolYear::where('is_current', true)->first();

        $studentPast = Student::create([
            'student_number' => 'STU-2022-0001',
            'first_name' => 'Past',
            'last_name' => 'Student',
            'grade_level' => 'Grade 1',
            'gender' => 'male',
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id' => $studentPast->id,
            'school_year_id' => $syPast->id,
            'grade_level' => 'Grade 1',
            'enrollment_status' => 'enrolled',
        ]);

        $studentActive = Student::create([
            'student_number' => 'STU-2026-0099',
            'first_name' => 'Active',
            'last_name' => 'Student',
            'grade_level' => 'Grade 5',
            'gender' => 'female',
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id' => $studentActive->id,
            'school_year_id' => $syActive->id,
            'grade_level' => 'Grade 5',
            'enrollment_status' => 'enrolled',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.analytics.index'));
        $response->assertOk();
        // The officially enrolled card displays "enrolled / totalRegistered"
        // Scoped to active year: 1 / 1
        $response->assertSee('1 / 1');
    }

    public function test_analytics_dashboard_switches_to_historical_academic_year(): void
    {
        $syPast = SchoolYear::create([
            'name' => '2023-2024',
            'start_date' => '2023-06-01',
            'end_date' => '2024-03-31',
            'is_current' => false,
        ]);

        $studentPast = Student::create([
            'student_number' => 'STU-2023-0001',
            'first_name' => 'Historical',
            'last_name' => 'Enrollee',
            'grade_level' => 'Grade 2',
            'gender' => 'female',
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id' => $studentPast->id,
            'school_year_id' => $syPast->id,
            'grade_level' => 'Grade 2',
            'enrollment_status' => 'enrolled',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.analytics.index', ['school_year_id' => $syPast->id]));
        $response->assertOk();
        $response->assertSee('Viewing Historical Analytics for');
        $response->assertSee('S.Y. 2023-2024');
        $response->assertSee('1 / 1');
    }

    public function test_analytics_csv_export_scoped_to_academic_year(): void
    {
        $syPast = SchoolYear::create([
            'name' => '2023-2024',
            'start_date' => '2023-06-01',
            'end_date' => '2024-03-31',
            'is_current' => false,
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.analytics.export', ['school_year_id' => $syPast->id]));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type') ?? '');
        $this->assertStringContainsString('2023_2024', $response->headers->get('Content-Disposition') ?? '');
    }

    public function test_population_analytics_scopes_to_selected_school_year(): void
    {
        $syPast = SchoolYear::create([
            'name' => '2024-2025',
            'start_date' => '2024-06-01',
            'end_date' => '2025-03-31',
            'is_current' => false,
        ]);

        $student = Student::create([
            'student_number' => 'STU-2024-0001',
            'first_name' => 'Population',
            'last_name' => 'Test',
            'grade_level' => 'Grade 4',
            'gender' => 'male',
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id' => $student->id,
            'school_year_id' => $syPast->id,
            'grade_level' => 'Grade 4',
            'enrollment_status' => 'enrolled',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.analytics.population', ['school_year_id' => $syPast->id]));
        $response->assertOk();
    }

    public function test_analytics_dashboard_provides_multi_year_historical_series(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.analytics.index'));
        $response->assertOk();

        $analytics = $response->viewData('analytics');
        $this->assertArrayHasKey('historical_years', $analytics['predictive']);
        $this->assertArrayHasKey('historical_series', $analytics['predictive']);
        $this->assertContains('2025-2026', $analytics['predictive']['historical_years']);
        $this->assertArrayHasKey('Kinder', $analytics['predictive']['historical_series']['2025-2026']);

        $response->assertSee('forecastHistorySwitch');
        $response->assertSee('1 Past Yr');
        $response->assertSee('2 Past Yrs');
        $response->assertSee('3 Past Yrs');
        $response->assertSee('All Past');
    }

    public function test_prescriptive_analytics_does_not_trigger_urgent_retention_on_low_sample_feedback(): void
    {
        $syActive = SchoolYear::where('is_current', true)->first();

        // Low Kinder utilization (9/25 = 36%) with 100% healthy retention (0 dropped/transferred)
        for ($i = 1; $i <= 9; $i++) {
            $stu = Student::create([
                'student_number' => "STU-2026-K{$i}",
                'first_name' => "Kinder{$i}",
                'last_name' => 'Pupil',
                'grade_level' => 'Kinder',
                'gender' => 'female',
                'enrollment_status' => 'enrolled',
            ]);
            Enrollment::create([
                'student_id' => $stu->id,
                'school_year_id' => $syActive->id,
                'grade_level' => 'Kinder',
                'enrollment_status' => 'enrolled',
            ]);
        }

        // Single neutral feedback (n=1 => 50% index, low confidence)
        $parent = ParentRecord::create([
            'first_name' => 'Single',
            'last_name' => 'Responder',
            'email' => 'single@example.com',
            'phone' => '09171112222',
        ]);
        Feedback::create([
            'parent_id' => $parent->id,
            'category' => 'Facilities',
            'subject' => 'Parking Note',
            'message' => 'Submitted enrollment packet today.',
            'rating' => 3,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.analytics.index'));
        $response->assertOk();
        $response->assertSee('Low Sample (n=1)');

        $analytics = $response->viewData('analytics');
        $prescriptive = $analytics['prescriptive'];

        $this->assertEquals('low', $prescriptive['default_scenario']);
        $kinderCard = collect($prescriptive['low_enrollment'])->firstWhere('grade', 'Kinder');
        $this->assertNotNull($kinderCard);
        $this->assertEquals('ADMISSIONS_OUTREACH', $kinderCard['type']);
        $this->assertNotEquals('URGENT_RETENTION', $kinderCard['priority']);
    }

    public function test_prescriptive_analytics_uses_cca_policies_when_retention_risk_is_corroborated(): void
    {
        $syActive = SchoolYear::where('is_current', true)->first();

        Discount::create([
            'name' => 'Sibling Honor Grant',
            'code' => 'SIBLING25',
            'type' => 'percentage',
            'amount' => 25.00,
            'applies_to_category' => 'Tuition',
            'applicable_grade_level' => 'All',
            'school_year_id' => $syActive->id,
            'is_active' => true,
        ]);

        InstallmentPolicy::create([
            'name' => 'Flexible 10-Month Tuition Plan',
            'grade_level' => 'All',
            'school_year_id' => $syActive->id,
            'payment_scheme' => 'installment',
            'downpayment_amount' => 5000.00,
            'number_of_installments' => 10,
            'frequency' => 'monthly',
            'is_active' => true,
        ]);

        $feeStruct = FeeStructure::create([
            'name' => 'Tuition Fee',
            'grade_level' => 'Kinder',
            'school_year_id' => $syActive->id,
            'amount' => 15000.00,
            'fee_type' => 'tuition',
            'is_active' => true,
        ]);

        // Seed 6 enrolled Kinder students (3 with past-due fees) + 2 dropped for real attrition
        for ($i = 1; $i <= 6; $i++) {
            $stu = Student::create([
                'student_number' => "STU-2026-R{$i}",
                'first_name' => "Enrolled{$i}",
                'last_name' => 'Learner',
                'grade_level' => 'Kinder',
                'gender' => 'male',
                'enrollment_status' => 'enrolled',
            ]);
            Enrollment::create([
                'student_id' => $stu->id,
                'school_year_id' => $syActive->id,
                'grade_level' => 'Kinder',
                'enrollment_status' => 'enrolled',
            ]);

            if ($i <= 3) {
                StudentFee::create([
                    'student_id' => $stu->id,
                    'fee_structure_id' => $feeStruct->id,
                    'school_year_id' => $syActive->id,
                    'total_amount' => 15000.00,
                    'amount_paid' => 0.00,
                    'balance' => 15000.00,
                    'status' => 'unpaid',
                    'due_date' => now()->subDays(15)->toDateString(),
                ]);
            }
        }

        for ($d = 1; $d <= 2; $d++) {
            $droppedStu = Student::create([
                'student_number' => "STU-2026-D{$d}",
                'first_name' => "Dropped{$d}",
                'last_name' => 'Learner',
                'grade_level' => 'Kinder',
                'gender' => 'female',
                'enrollment_status' => 'dropped',
            ]);
            Enrollment::create([
                'student_id' => $droppedStu->id,
                'school_year_id' => $syActive->id,
                'grade_level' => 'Kinder',
                'enrollment_status' => 'dropped',
            ]);
        }

        $response = $this->actingAs($this->adminUser)->get(route('admin.analytics.index'));
        $response->assertOk();

        $prescriptive = $response->viewData('analytics')['prescriptive'];
        $kinderCard = collect($prescriptive['low_enrollment'])->firstWhere('grade', 'Kinder');

        $this->assertNotNull($kinderCard);
        $this->assertEquals('RETENTION_FINANCE', $kinderCard['type']);
        $this->assertEquals('high', $kinderCard['severity']);

        $actionsBlob = implode(' ', $kinderCard['action_items']);
        $this->assertStringContainsString('Flexible 10-Month Tuition Plan', $actionsBlob);
        $this->assertStringContainsString('Sibling Honor Grant (25%)', $actionsBlob);
    }

    public function test_analytics_dashboard_counts_distinct_unsettled_students_and_fee_items(): void
    {
        $syActive = SchoolYear::where('is_current', true)->first();

        $student = Student::create([
            'student_number' => 'STU-2026-FIN1',
            'first_name' => 'Single',
            'last_name' => 'Student',
            'grade_level' => 'Grade 1',
            'gender' => 'female',
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id' => $student->id,
            'school_year_id' => $syActive->id,
            'grade_level' => 'Grade 1',
            'enrollment_status' => 'enrolled',
        ]);

        foreach (['Tuition', 'Books', 'Miscellaneous'] as $feeName) {
            $fs = FeeStructure::create([
                'name' => $feeName,
                'grade_level' => 'Grade 1',
                'school_year_id' => $syActive->id,
                'amount' => 2000.00,
                'fee_type' => 'tuition',
                'is_active' => true,
            ]);
            StudentFee::create([
                'student_id' => $student->id,
                'fee_structure_id' => $fs->id,
                'school_year_id' => $syActive->id,
                'total_amount' => 2000.00,
                'amount_paid' => 0.00,
                'balance' => 2000.00,
                'status' => 'unpaid',
            ]);
        }

        $response = $this->actingAs($this->adminUser)->get(route('admin.analytics.index'));
        $response->assertOk();
        $this->assertEquals(1, $response->viewData('pendingCount'));
        $this->assertEquals(3, $response->viewData('pendingFeeItemsCount'));
        $response->assertSee('unsettled student (3 fee items)');
    }

    public function test_prescriptive_analytics_auto_selects_surge_scenario_when_deficit_exists(): void
    {
        $syActive = SchoolYear::where('is_current', true)->first();

        // Exceed Grade 1 30-seat room capacity cleanly (35 enrolled across Grade 1)
        for ($i = 1; $i <= 35; $i++) {
            $stu = Student::create([
                'student_number' => "STU-2026-S{$i}",
                'first_name' => "Surge{$i}",
                'last_name' => 'Pupil',
                'grade_level' => 'Grade 1',
                'gender' => 'male',
                'enrollment_status' => 'enrolled',
            ]);
            Enrollment::create([
                'student_id' => $stu->id,
                'school_year_id' => $syActive->id,
                'grade_level' => 'Grade 1',
                'enrollment_status' => 'enrolled',
            ]);
        }

        $response = $this->actingAs($this->adminUser)->get(route('admin.analytics.index'));
        $response->assertOk();

        $prescriptive = $response->viewData('analytics')['prescriptive'];
        $this->assertEquals('surge', $prescriptive['default_scenario']);
        $this->assertNotEmpty($prescriptive['high_surge']);
    }

    public function test_prescriptive_analytics_scopes_installment_policies_and_promo_discounts_by_grade(): void
    {
        $syActive = SchoolYear::where('is_current', true)->first();

        for ($i = 1; $i <= 5; $i++) {
            $stu = Student::create([
                'student_number' => "STU-2026-KP{$i}",
                'first_name' => "KinderPromo{$i}",
                'last_name' => 'Pupil',
                'grade_level' => 'Kinder',
                'gender' => 'female',
                'enrollment_status' => 'enrolled',
            ]);
            Enrollment::create([
                'student_id' => $stu->id,
                'school_year_id' => $syActive->id,
                'grade_level' => 'Kinder',
                'enrollment_status' => 'enrolled',
            ]);
        }

        // Student whose legacy pointer was Kinder, but active SY enrollment is Grade 1 (should NOT count under Kinder!)
        $promoted = Student::create([
            'student_number' => 'STU-2026-PROM1',
            'first_name' => 'Promoted',
            'last_name' => 'Pupil',
            'grade_level' => 'Kindergarten',
            'gender' => 'male',
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id' => $promoted->id,
            'school_year_id' => $syActive->id,
            'grade_level' => 'Grade 1',
            'enrollment_status' => 'enrolled',
        ]);
        $fs = FeeStructure::create([
            'name' => 'Grade 1 Tuition',
            'grade_level' => 'Grade 1',
            'school_year_id' => $syActive->id,
            'amount' => 5000.00,
            'fee_type' => 'tuition',
            'is_active' => true,
        ]);
        StudentFee::create([
            'student_id' => $promoted->id,
            'fee_structure_id' => $fs->id,
            'school_year_id' => $syActive->id,
            'total_amount' => 5000.00,
            'amount_paid' => 0.00,
            'balance' => 5000.00,
            'status' => 'unpaid',
        ]);

        Discount::create([
            'name' => 'Special Adjustment - Tuition for Late Enrollee',
            'code' => 'LATEADJ',
            'type' => 'fixed_amount',
            'amount' => 2000.00,
            'applies_to_category' => 'Tuition',
            'applicable_grade_level' => 'All',
            'school_year_id' => $syActive->id,
            'is_active' => true,
        ]);
        Discount::create([
            'name' => 'Early Enrollee Grant',
            'code' => 'EARLY10',
            'type' => 'percentage',
            'amount' => 10.00,
            'applies_to_category' => 'Tuition',
            'applicable_grade_level' => 'Kinder',
            'school_year_id' => $syActive->id,
            'is_active' => true,
        ]);

        InstallmentPolicy::create([
            'name' => 'Standard 10-Month Installment - Grade 1',
            'grade_level' => 'Grade 1',
            'school_year_id' => $syActive->id,
            'payment_scheme' => 'installment',
            'downpayment_amount' => 5000.00,
            'number_of_installments' => 10,
            'frequency' => 'monthly',
            'is_active' => true,
        ]);
        InstallmentPolicy::create([
            'name' => 'Standard 10-Month Installment - Kindergarten',
            'grade_level' => 'Kindergarten',
            'school_year_id' => $syActive->id,
            'payment_scheme' => 'installment',
            'downpayment_amount' => 5000.00,
            'number_of_installments' => 10,
            'frequency' => 'monthly',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->adminUser)->get(route('admin.analytics.index'));
        $response->assertOk();

        $kinderCard = collect($response->viewData('analytics')['prescriptive']['low_enrollment'])
            ->firstWhere('grade', 'Kinder');
        $this->assertNotNull($kinderCard);

        $actionsBlob = implode(' ', $kinderCard['action_items']);
        $this->assertStringContainsString('Early Enrollee Grant (10%)', $actionsBlob);
        $this->assertStringNotContainsString('Special Adjustment - Tuition for Late Enrollee', $actionsBlob);
        $this->assertStringContainsString('Standard 10-Month Installment - Kindergarten', $actionsBlob);
        $this->assertStringNotContainsString('Standard 10-Month Installment - Grade 1', $actionsBlob);
        $this->assertStringNotContainsString('unsettled Kinder billing account', $actionsBlob);
    }
}
