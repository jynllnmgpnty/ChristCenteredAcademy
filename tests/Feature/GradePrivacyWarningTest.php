<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradePrivacyWarningTest extends TestCase
{
    use RefreshDatabase;

    private SchoolYear $schoolYear;
    private Student $student;
    private User $studentUser;
    private User $parentUser;
    private ParentRecord $parentRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date'   => '2027-03-31',
            'is_current' => true,
        ]);

        $this->studentUser = User::create([
            'name'       => 'Juan Dela Cruz',
            'first_name' => 'Juan',
            'last_name'  => 'Dela Cruz',
            'email'      => 'juan.delacruz@student.ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'student',
            'is_active'  => true,
        ]);

        $this->student = Student::create([
            'user_id'           => $this->studentUser->id,
            'first_name'        => 'Juan',
            'last_name'         => 'Dela Cruz',
            'student_number'    => '2026-0001',
            'grade_level'       => 'Grade 4',
            'school_year_id'    => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);

        Enrollment::create([
            'student_id'        => $this->student->id,
            'school_year_id'    => $this->schoolYear->id,
            'grade_level'       => 'Grade 4',
            'enrollment_status' => 'enrolled',
        ]);

        $this->parentUser = User::create([
            'name'       => 'Maria Dela Cruz',
            'first_name' => 'Maria',
            'last_name'  => 'Dela Cruz',
            'email'      => 'maria.delacruz@parent.ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'parent',
            'is_active'  => true,
        ]);

        $this->parentRecord = ParentRecord::create([
            'user_id'    => $this->parentUser->id,
            'first_name' => 'Maria',
            'last_name'  => 'Dela Cruz',
            'email'      => 'maria.delacruz@parent.ccalipacity.edu.ph',
        ]);

        // Link parent to student via pivot
        $this->parentRecord->students()->attach($this->student->id);
    }

    public function test_parent_grade_card_view_displays_privacy_warning_note(): void
    {
        $response = $this->actingAs($this->parentUser)
            ->get(route('parent.grades.index', ['student_id' => $this->student->id]));

        $response->assertOk();
        $response->assertSee('DO NOT SCREENSHOT, RECORD, OR SHARE ON SOCIAL MEDIA');
        $response->assertSee('Republic Act No. 10173');
        $response->assertSee('No Screen Capture or Photos');
        $response->assertSee('Prohibited on Social Media');
        $response->assertSee('Protected Sensitive PII');
        $response->assertSee('Official Certified Copies');

        // Verify Anti-Capture Screen Shield is present but visual watermark overlay is removed
        $response->assertSee('grade-card-shield-container');
        $response->assertDontSee('forensic-watermark-overlay');
        $response->assertSee('SCREEN CAPTURE SHIELD ACTIVE');
        $response->assertSee('PARENT Maria Dela Cruz');
    }

    public function test_student_grade_card_view_displays_privacy_warning_note(): void
    {
        $response = $this->actingAs($this->studentUser)
            ->get(route('student.grades.index'));

        $response->assertOk();
        $response->assertSee('DO NOT SCREENSHOT, RECORD, OR SHARE ON SOCIAL MEDIA');
        $response->assertSee('Republic Act No. 10173');
        $response->assertSee('No Screen Capture or Photos');
        $response->assertSee('Prohibited on Social Media');
        $response->assertSee('Protected Sensitive PII');
        $response->assertSee('Official Certified Copies');

        // Verify Anti-Capture Screen Shield is present but visual watermark overlay is removed
        $response->assertSee('grade-card-shield-container');
        $response->assertDontSee('forensic-watermark-overlay');
        $response->assertSee('SCREEN CAPTURE SHIELD ACTIVE');
        $response->assertSee('STUDENT Juan Dela Cruz');
    }
}
