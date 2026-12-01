<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\FeeStructure;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PastAcademicYearsArchivedFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_create_strictly_isolates_active_school_year_and_excludes_archived_students_across_all_years(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Create academic years from 2022 to 2027
        $sy2022 = SchoolYear::create(['name' => '2022-2023', 'start_date' => '2022-08-01', 'end_date' => '2023-05-31', 'is_current' => false]);
        $sy2023 = SchoolYear::create(['name' => '2023-2024', 'start_date' => '2023-08-01', 'end_date' => '2024-05-31', 'is_current' => false]);
        $sy2024 = SchoolYear::create(['name' => '2024-2025', 'start_date' => '2024-08-01', 'end_date' => '2025-05-31', 'is_current' => false]);
        $sy2025 = SchoolYear::create(['name' => '2025-2026', 'start_date' => '2025-08-01', 'end_date' => '2026-05-31', 'is_current' => false]);
        $sy2026 = SchoolYear::create(['name' => '2026-2027', 'start_date' => '2026-08-01', 'end_date' => '2027-05-31', 'is_current' => true]);

        $years = [$sy2022, $sy2023, $sy2024, $sy2025, $sy2026];

        // Seed fee structures & students for each year
        foreach ($years as $sy) {
            $fee = FeeStructure::create([
                'name'           => 'Tuition Fee',
                'grade_level'    => 'Grade 6',
                'fee_type'       => 'tuition',
                'amount'         => 19000,
                'school_year_id' => $sy->id,
                'is_active'      => true,
            ]);

            $prefix = substr($sy->name, 2, 2);

            // 1. Active student
            $u1 = User::factory()->create(['role' => 'student']);
            $sActive = Student::create([
                'user_id'           => $u1->id,
                'student_number'    => "SN-{$prefix}-ACT",
                'first_name'        => "Active{$prefix}",
                'last_name'         => "Learner",
                'grade_level'       => 'Grade 6',
                'school_year_id'    => $sy->id,
                'enrollment_status' => 'enrolled',
                'payment_scheme'    => 'installment',
            ]);
            Enrollment::create([
                'student_id'        => $sActive->id,
                'school_year_id'    => $sy->id,
                'grade_level'       => 'Grade 6',
                'enrollment_status' => 'enrolled',
                'payment_scheme'    => 'installment',
            ]);
            StudentFee::create([
                'student_id'       => $sActive->id,
                'fee_structure_id' => $fee->id,
                'school_year_id'   => $sy->id,
                'total_amount'     => 19000,
                'amount_paid'      => 5000,
                'balance'          => 14000,
                'status'           => 'partial',
            ]);

            // 2. Archived at student profile level
            $u2 = User::factory()->create(['role' => 'student']);
            $sArcProfile = Student::create([
                'user_id'           => $u2->id,
                'student_number'    => "SN-{$prefix}-ARC1",
                'first_name'        => "ArchivedProfile{$prefix}",
                'last_name'         => "Learner",
                'grade_level'       => 'Grade 6',
                'school_year_id'    => $sy->id,
                'enrollment_status' => 'archived',
                'payment_scheme'    => 'installment',
            ]);
            Enrollment::create([
                'student_id'        => $sArcProfile->id,
                'school_year_id'    => $sy->id,
                'grade_level'       => 'Grade 6',
                'enrollment_status' => 'enrolled',
                'payment_scheme'    => 'installment',
            ]);
            StudentFee::create([
                'student_id'       => $sArcProfile->id,
                'fee_structure_id' => $fee->id,
                'school_year_id'   => $sy->id,
                'total_amount'     => 19000,
                'amount_paid'      => 0,
                'balance'          => 19000,
                'status'           => 'unpaid',
            ]);

            // 3. Archived at enrollment level
            $u3 = User::factory()->create(['role' => 'student']);
            $sArcEnrollment = Student::create([
                'user_id'           => $u3->id,
                'student_number'    => "SN-{$prefix}-ARC2",
                'first_name'        => "ArchivedEnrollment{$prefix}",
                'last_name'         => "Learner",
                'grade_level'       => 'Grade 6',
                'school_year_id'    => $sy->id,
                'enrollment_status' => 'enrolled',
                'payment_scheme'    => 'installment',
            ]);
            Enrollment::create([
                'student_id'        => $sArcEnrollment->id,
                'school_year_id'    => $sy->id,
                'grade_level'       => 'Grade 6',
                'enrollment_status' => 'archived',
                'payment_scheme'    => 'installment',
            ]);
            StudentFee::create([
                'student_id'       => $sArcEnrollment->id,
                'fee_structure_id' => $fee->id,
                'school_year_id'   => $sy->id,
                'total_amount'     => 19000,
                'amount_paid'      => 0,
                'balance'          => 19000,
                'status'           => 'unpaid',
            ]);
        }

        // --- Test 1: Default Active Request (2026-2027) ---
        $response = $this->actingAs($admin)->get(route('admin.payments.create'));
        $response->assertOk();

        // Must see current active learner
        $response->assertSee('Active26 Learner');
        $response->assertSee('SN-26-ACT');

        // Must NOT see any current archived learners
        $response->assertDontSee('ArchivedProfile26 Learner');
        $response->assertDontSee('ArchivedEnrollment26 Learner');
        $response->assertDontSee('SN-26-ARC1');
        $response->assertDontSee('SN-26-ARC2');

        // Must NOT see any past active learners (2022 to 2025)
        $response->assertDontSee('Active22 Learner');
        $response->assertDontSee('Active23 Learner');
        $response->assertDontSee('Active24 Learner');
        $response->assertDontSee('Active25 Learner');

        // Must NOT see any past archived learners
        $response->assertDontSee('ArchivedProfile22 Learner');
        $response->assertDontSee('ArchivedProfile24 Learner');
        $response->assertDontSee('ArchivedEnrollment24 Learner');

        // --- Test 2: Browsing Past School Year 2023-2024 ---
        $pastResponse = $this->actingAs($admin)->get(route('admin.payments.create', ['school_year_id' => $sy2023->id]));
        $pastResponse->assertOk();

        // Must see 2023 active learner
        $pastResponse->assertSee('Active23 Learner');
        $pastResponse->assertSee('SN-23-ACT');

        // Must NOT see 2023 archived learners
        $pastResponse->assertDontSee('ArchivedProfile23 Learner');
        $pastResponse->assertDontSee('ArchivedEnrollment23 Learner');
        $pastResponse->assertDontSee('SN-23-ARC1');
        $pastResponse->assertDontSee('SN-23-ARC2');

        // Must NOT see current 2026 learners
        $pastResponse->assertDontSee('Active26 Learner');
    }

    public function test_payment_create_isolates_active_school_year_across_all_grade_levels(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $syPast = SchoolYear::create(['name' => '2024-2025', 'start_date' => '2024-08-01', 'end_date' => '2025-05-31', 'is_current' => false]);
        $syActive = SchoolYear::create(['name' => '2026-2027', 'start_date' => '2026-08-01', 'end_date' => '2027-05-31', 'is_current' => true]);

        // Grades to test: Kinder, Grade 1, Grade 4, Grade 6
        $testGrades = ['Kinder', 'Grade 1', 'Grade 4', 'Grade 6'];

        foreach ($testGrades as $grade) {
            $cleanG = str_replace(' ', '', $grade);

            // 1. Past student from 2024-2025 in this grade (status = enrolled)
            $uPast = User::factory()->create(['role' => 'student']);
            $sPast = Student::create([
                'user_id'           => $uPast->id,
                'student_number'    => "SN-PAST-{$cleanG}",
                'first_name'        => "PastStudent",
                'last_name'         => "{$cleanG}",
                'grade_level'       => $grade,
                'school_year_id'    => $syPast->id,
                'enrollment_status' => 'enrolled',
                'payment_scheme'    => 'installment',
            ]);
            Enrollment::create([
                'student_id'        => $sPast->id,
                'school_year_id'    => $syPast->id,
                'grade_level'       => $grade,
                'enrollment_status' => 'enrolled',
                'payment_scheme'    => 'installment',
            ]);

            // 2. Active student in 2026-2027 in this grade (status = enrolled)
            $uActive = User::factory()->create(['role' => 'student']);
            $sActive = Student::create([
                'user_id'           => $uActive->id,
                'student_number'    => "SN-ACTIVE-{$cleanG}",
                'first_name'        => "ActiveStudent",
                'last_name'         => "{$cleanG}",
                'grade_level'       => $grade,
                'school_year_id'    => $syActive->id,
                'enrollment_status' => 'enrolled',
                'payment_scheme'    => 'installment',
            ]);
            Enrollment::create([
                'student_id'        => $sActive->id,
                'school_year_id'    => $syActive->id,
                'grade_level'       => $grade,
                'enrollment_status' => 'enrolled',
                'payment_scheme'    => 'installment',
            ]);
        }

        $response = $this->actingAs($admin)->get(route('admin.payments.create'));
        $response->assertOk();

        foreach ($testGrades as $grade) {
            $cleanG = str_replace(' ', '', $grade);

            // Active 2026-2027 students must be visible in their respective grade
            $response->assertSee("ActiveStudent {$cleanG}");
            $response->assertSee("SN-ACTIVE-{$cleanG}");

            // Past students must NOT leak into the active 2026-2027 cashier roster
            $response->assertDontSee("PastStudent {$cleanG}");
            $response->assertDontSee("SN-PAST-{$cleanG}");
        }
    }
}

