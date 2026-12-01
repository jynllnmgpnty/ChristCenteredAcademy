<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportCardSchoolYearScopeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected SchoolYear $activeSy;
    protected SchoolYear $pastSy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'admin_role' => User::ADMIN_ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $this->pastSy = SchoolYear::create([
            'name' => '2024-2025',
            'start_date' => '2024-08-01',
            'end_date' => '2025-05-31',
            'is_current' => false,
        ]);

        $this->activeSy = SchoolYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('admin.report-cards.index'));
        $response->assertRedirect(route('login', ['portal' => 'admin']));
    }

    public function test_report_cards_defaults_to_active_school_year_and_excludes_historical_students(): void
    {
        // Student in past SY
        $pastStudent = Student::create([
            'student_number' => 'PAST-001',
            'lrn' => '111122223333',
            'first_name' => 'PastLearnerFirst',
            'last_name' => 'PastLearnerLast',
            'school_year_id' => $this->pastSy->id,
            'grade_level' => 'Kinder',
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id' => $pastStudent->id,
            'school_year_id' => $this->pastSy->id,
            'grade_level' => 'Kinder',
            'enrollment_status' => 'enrolled',
        ]);

        // Student in active SY
        $currentStudent = Student::create([
            'student_number' => 'CURR-001',
            'lrn' => '444455556666',
            'first_name' => 'CurrStudentFirst',
            'last_name' => 'CurrStudentLast',
            'school_year_id' => $this->activeSy->id,
            'grade_level' => 'Grade 1',
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id' => $currentStudent->id,
            'school_year_id' => $this->activeSy->id,
            'grade_level' => 'Grade 1',
            'enrollment_status' => 'enrolled',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.report-cards.index'));

        $response->assertStatus(200);
        $response->assertSee('CurrStudentLast');
        $response->assertDontSee('PastLearnerLast');
        $response->assertViewHas('selectedSchoolYearId', $this->activeSy->id);

        $students = $response->viewData('students');
        $this->assertTrue($students->pluck('student_number')->contains('CURR-001'));
        $this->assertFalse($students->pluck('student_number')->contains('PAST-001'));

        $readiness = $response->viewData('sectionReadiness');
        $this->assertIsArray($readiness);
        $this->assertEquals(0, $readiness['Kinder']['total']);
        $this->assertEquals(1, $readiness['Grade 1']['total']);
    }

    public function test_report_cards_can_switch_to_past_school_year(): void
    {
        $pastStudent = Student::create([
            'student_number' => 'PAST-002',
            'lrn' => '999988887777',
            'first_name' => 'PastChildFirst',
            'last_name' => 'PastChildLast',
            'school_year_id' => $this->pastSy->id,
            'grade_level' => 'Kinder',
            'enrollment_status' => 'enrolled',
        ]);
        Enrollment::create([
            'student_id' => $pastStudent->id,
            'school_year_id' => $this->pastSy->id,
            'grade_level' => 'Kinder',
            'enrollment_status' => 'enrolled',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.report-cards.index', [
            'school_year_id' => $this->pastSy->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('PastChildLast');
        $readiness = $response->viewData('sectionReadiness');
        $this->assertEquals(1, $readiness['Kinder']['total']);

        $students = $response->viewData('students');
        $this->assertTrue($students->pluck('student_number')->contains('PAST-002'));
    }
}
