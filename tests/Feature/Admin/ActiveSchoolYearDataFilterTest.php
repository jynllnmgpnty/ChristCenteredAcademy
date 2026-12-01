<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActiveSchoolYearDataFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $syCurrent;
    private SchoolYear $syPrevious;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'       => 'Admin Officer',
            'first_name' => 'Admin',
            'last_name'  => 'Officer',
            'email'      => 'officer@ccalipacity.edu.ph',
            'password'   => bcrypt('password'),
            'role'       => 'admin',
            'is_active'  => true,
        ]);

        // Active current year
        $this->syCurrent = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        // Previous inactive year
        $this->syPrevious = SchoolYear::create([
            'name'       => '2025-2026',
            'start_date' => '2025-08-01',
            'end_date'   => '2026-05-31',
            'is_current' => false,
        ]);
    }

    public function test_student_directory_only_shows_data_of_active_school_year_by_default(): void
    {
        // Student in active year
        $currentStudent = Student::create([
            'student_number'    => '26-1001',
            'first_name'        => 'Current',
            'last_name'         => 'Learner',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->syCurrent->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'full_payment',
        ]);

        // Student in previous year
        $previousStudent = Student::create([
            'student_number'    => '25-9001',
            'first_name'        => 'Past',
            'last_name'         => 'Learner',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->syPrevious->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'full_payment',
        ]);

        // 1. Visiting directory with no filter defaults to active current year
        $response = $this->actingAs($this->admin)->get(route('admin.students.index'));
        $response->assertOk();
        $response->assertSee('26-1001');
        $response->assertSee('Current');
        $response->assertDontSee('25-9001');
        $response->assertDontSee('Past');

        // 2. Explicitly filtering by previous year shows only previous year's students
        $prevResponse = $this->actingAs($this->admin)->get(route('admin.students.index', ['school_year_id' => $this->syPrevious->id]));
        $prevResponse->assertOk();
        $prevResponse->assertDontSee('26-1001');
        $prevResponse->assertSee('25-9001');
        $prevResponse->assertSee('Past');

        // 3. Filtering by 'all' shows both
        $allResponse = $this->actingAs($this->admin)->get(route('admin.students.index', ['school_year_id' => 'all']));
        $allResponse->assertOk();
        $allResponse->assertSee('26-1001');
        $allResponse->assertSee('25-9001');
    }

    public function test_admin_dashboard_metrics_are_scoped_to_active_school_year(): void
    {
        // 3 students in current year
        Student::create([
            'student_number'    => '26-2001',
            'first_name'        => 'Alpha',
            'last_name'         => 'Current',
            'grade_level'       => 'Grade 2',
            'school_year_id'    => $this->syCurrent->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'full_payment',
        ]);
        Student::create([
            'student_number'    => '26-2002',
            'first_name'        => 'Bravo',
            'last_name'         => 'Current',
            'grade_level'       => 'Grade 3',
            'school_year_id'    => $this->syCurrent->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        // 5 students in previous year
        for ($i = 1; $i <= 5; $i++) {
            Student::create([
                'student_number'    => "25-300{$i}",
                'first_name'        => "OldStudent{$i}",
                'last_name'         => 'Past',
                'grade_level'       => 'Grade 4',
                'school_year_id'    => $this->syPrevious->id,
                'enrollment_status' => 'enrolled',
                'payment_scheme'    => 'full_payment',
            ]);
        }

        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $response->assertOk();

        // Dashboard total students should be 2 (current year only, not 2 + 5 = 7)
        $this->assertEquals(2, $response->viewData('totalStudents'));
        $response->assertSee('2026-2027');
    }

    public function test_switching_active_academic_year_seamlessly_shifts_displayed_data(): void
    {
        Student::create([
            'student_number'    => '26-5001',
            'first_name'        => 'George',
            'last_name'         => 'CurrentTerm',
            'grade_level'       => 'Grade 5',
            'school_year_id'    => $this->syCurrent->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        Student::create([
            'student_number'    => '25-5001',
            'first_name'        => 'Fiona',
            'last_name'         => 'PreviousTerm',
            'grade_level'       => 'Grade 5',
            'school_year_id'    => $this->syPrevious->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        // Initially 2026-2027 is active -> sees George, not Fiona
        $resp1 = $this->actingAs($this->admin)->get(route('admin.students.index'));
        $resp1->assertSee('George');
        $resp1->assertDontSee('Fiona');

        // Past school year cannot be activated because it is historical data
        $blockedResp = $this->actingAs($this->admin)->post(route('admin.school-years.set-active', $this->syPrevious));
        $blockedResp->assertRedirect(route('admin.school-years.index'));
        $blockedResp->assertSessionHas('error');
        $this->assertFalse($this->syPrevious->fresh()->is_current);

        // An upcoming operational academic year CAN be activated
        $syUpcoming = SchoolYear::create([
            'name'       => '2027-2028',
            'start_date' => '2027-08-01',
            'end_date'   => '2028-05-31',
            'is_current' => false,
        ]);

        $setActiveResp = $this->actingAs($this->admin)->post(route('admin.school-years.set-active', $syUpcoming));
        $setActiveResp->assertRedirect(route('admin.school-years.index'));
        $setActiveResp->assertSessionHas('success');

        // Verify database state: 2027-2028 is now current, 2026-2027 is inactive
        $this->assertTrue($syUpcoming->fresh()->is_current);
        $this->assertFalse($this->syCurrent->fresh()->is_current);
    }

    public function test_activating_an_upcoming_year_syncs_the_profile_pointer_from_enrollments(): void
    {
        $upcoming = SchoolYear::create([
            'name'       => '2027-2028',
            'start_date' => '2027-08-01',
            'end_date'   => '2028-05-31',
            'is_current' => false,
        ]);

        $student = Student::create([
            'student_number'    => '27-9001',
            'first_name'        => 'Pointer',
            'last_name'         => 'Learner',
            'grade_level'       => 'Grade 5',
            'school_year_id'    => $this->syPrevious->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        // The permanent profile is still pointing at the old year, but the
        // upcoming enrollment already exists.
        Enrollment::create([
            'student_id'     => $student->id,
            'school_year_id' => $upcoming->id,
            'grade_level'    => 'Grade 6',
            'enrollment_status' => 'enrolled',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.school-years.set-active', $upcoming));

        $response->assertRedirect(route('admin.school-years.index'));
        $response->assertSessionHas('success');

        $student->refresh();
        $this->assertEquals($upcoming->id, $student->school_year_id);
        $this->assertEquals('Grade 6', $student->grade_level);
        $this->assertEquals('enrolled', $student->enrollment_status);
    }

    public function test_past_sis_data_can_be_searched_and_displayed_without_activating_school_year(): void
    {
        // Student in active year
        Student::create([
            'student_number'    => '26-7001',
            'first_name'        => 'ActiveChild',
            'last_name'         => 'CurrentTerm',
            'grade_level'       => 'Grade 2',
            'school_year_id'    => $this->syCurrent->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        // Student in past year
        Student::create([
            'student_number'    => '25-7001',
            'first_name'        => 'HistoricalChild',
            'last_name'         => 'PastTerm',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->syPrevious->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'full_payment',
        ]);

        // 1. Direct search by keyword without specifying school year discovers historical student without activation
        $searchResp = $this->actingAs($this->admin)->get(route('admin.students.index', ['search' => 'HistoricalChild']));
        $searchResp->assertOk();
        $searchResp->assertSee('HistoricalChild');
        $searchResp->assertSee('25-7001');

        // 2. Direct filter by past academic year displays past SIS data without activating
        $filterResp = $this->actingAs($this->admin)->get(route('admin.students.index', ['school_year_id' => $this->syPrevious->id]));
        $filterResp->assertOk();
        $filterResp->assertSee('HistoricalChild');
        $filterResp->assertDontSee('ActiveChild');

        // Verify that 2026-2027 remained active and was NEVER changed
        $this->assertTrue($this->syCurrent->fresh()->is_current);
        $this->assertFalse($this->syPrevious->fresh()->is_current);
    }

    public function test_all_grade_levels_and_all_academic_search_works_properly(): void
    {
        $s1 = Student::create([
            'student_number'    => '26-8001',
            'first_name'        => 'Lucas',
            'last_name'         => 'Mendoza',
            'grade_level'       => 'Grade 1',
            'school_year_id'    => $this->syCurrent->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
        ]);

        $s2 = Student::create([
            'student_number'    => '25-8002',
            'first_name'        => 'Mateo',
            'last_name'         => 'Mendoza',
            'grade_level'       => 'Grade 6',
            'school_year_id'    => $this->syPrevious->id,
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'full_payment',
        ]);

        // 1. "All Grade Levels" (grade_level="") with active year: returns all grade levels in active year
        $resAllGrades = $this->actingAs($this->admin)->get(route('admin.students.index', [
            'grade_level' => '',
        ]));
        $resAllGrades->assertOk();
        $resAllGrades->assertSee('Lucas');

        // 2. "All Academic Years" (school_year_id="all") with All Grade Levels (grade_level=""): returns students from all terms
        $resAllAcademic = $this->actingAs($this->admin)->get(route('admin.students.index', [
            'school_year_id' => 'all',
            'grade_level'    => '',
        ]));
        $resAllAcademic->assertOk();
        $resAllAcademic->assertSee('Lucas');
        $resAllAcademic->assertSee('Mateo');

        // 3. Search across all academic years with all grade levels
        $resSearchAll = $this->actingAs($this->admin)->get(route('admin.students.index', [
            'school_year_id' => 'all',
            'grade_level'    => '',
            'search'         => 'Mendoza',
        ]));
        $resSearchAll->assertOk();
        $resSearchAll->assertSee('Lucas');
        $resSearchAll->assertSee('Mateo');

        // 4. Full name search across terms
        $resFullName = $this->actingAs($this->admin)->get(route('admin.students.index', [
            'school_year_id' => 'all',
            'search'         => 'Mateo Mendoza',
        ]));
        $resFullName->assertOk();
        $resFullName->assertSee('Mateo');
        $resFullName->assertDontSee('Lucas');
    }
}

