<?php

namespace Tests\Feature\Admin;

use App\Models\Enrollment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolYearDeletionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $currentYear;
    private SchoolYear $historicalYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'       => 'System Admin',
            'first_name' => 'System',
            'last_name'  => 'Admin',
            'email'      => 'admin@ccalipacity.edu.ph',
            'password'   => bcrypt('password'),
            'role'       => 'admin',
            'is_active'  => true,
        ]);

        $this->currentYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $this->historicalYear = SchoolYear::create([
            'name'       => '2025-2026',
            'start_date' => '2025-08-01',
            'end_date'   => '2026-05-31',
            'is_current' => false,
        ]);
    }

    public function test_school_year_with_enrollment_history_cannot_be_deleted(): void
    {
        $student = Student::create([
            'student_number'    => '26-DEL-01',
            'first_name'        => 'Delete',
            'last_name'         => 'Guard',
            'grade_level'       => 'Grade 2',
            'school_year_id'    => $this->currentYear->id,
            'payment_scheme'    => 'installment',
            'enrollment_status' => 'enrolled',
        ]);

        $enrollment = Enrollment::create([
            'student_id'        => $student->id,
            'school_year_id'    => $this->historicalYear->id,
            'grade_level'       => 'Grade 2',
            'enrollment_status' => 'enrolled',
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.school-years.destroy', $this->historicalYear));

        $response->assertRedirect(route('admin.school-years.index'));
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('school_years', ['id' => $this->historicalYear->id]);
        $this->assertDatabaseHas('enrollments', ['id' => $enrollment->id]);

        // The model-level guard also refuses the delete.
        $this->assertFalse($this->historicalYear->fresh()->delete());
        $this->assertDatabaseHas('school_years', ['id' => $this->historicalYear->id]);
    }

    public function test_empty_school_year_can_be_deleted(): void
    {
        $emptyYear = SchoolYear::create([
            'name'       => '2024-2025',
            'start_date' => '2024-08-01',
            'end_date'   => '2025-05-31',
            'is_current' => false,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.school-years.destroy', $emptyYear));

        $response->assertRedirect(route('admin.school-years.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('school_years', ['id' => $emptyYear->id]);
    }
}
