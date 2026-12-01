<?php

namespace Tests\Feature\Admin;

use App\Models\Classroom;
use App\Models\ClassSchedule;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\SubjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurriculumHubTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $teacher;
    private SchoolYear $schoolYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role'       => 'admin',
            'admin_role' => 'super_admin',
            'is_active'  => true,
        ]);

        $this->teacher = User::factory()->create([
            'name'      => 'Teacher Maria Santos',
            'role'      => 'teacher',
            'is_active' => true,
        ]);

        $this->schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date'   => '2027-03-31',
            'is_current' => true,
        ]);
    }

    public function test_admin_can_view_unified_curriculum_hub(): void
    {
        Subject::create([
            'code'        => 'MATH-G1',
            'name'        => 'Mathematics 1',
            'grade_level' => 'Grade 1',
            'description' => 'Primary Math',
        ]);

        $response = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->get(route('admin.curriculum.index'));

        $response->assertStatus(200);
        $response->assertSee('Curriculum, Teaching Loads &amp; Timetable Hub', false);
        $response->assertSee('Mathematics 1');
        $response->assertDontSee('MATH-G1');
    }

    public function test_quick_setup_creates_subject_without_manual_code_and_schedules_in_one_step(): void
    {
        $response = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.curriculum.quick-setup'), [
                'subject_mode'   => 'new',
                'name'           => 'Science',
                'grade_level'    => 'Grade 2',
                'description'    => 'Elementary Science',
                'school_year_id' => $this->schoolYear->id,
                'teacher_id'     => $this->teacher->id,
                'days_of_week'   => ['Monday', 'Wednesday', 'Friday'],
                'start_time'     => '08:00',
                'end_time'       => '09:00',
                'room'           => 'Room 102',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $subject = Subject::where('name', 'Science')->where('grade_level', 'Grade 2')->first();
        $this->assertNotNull($subject);
        $this->assertEquals('SCIE-G2', $subject->code);

        $assignment = SubjectAssignment::where('subject_id', $subject->id)
            ->where('school_year_id', $this->schoolYear->id)
            ->first();
        $this->assertNotNull($assignment);
        $this->assertEquals($this->teacher->id, $assignment->teacher_id);

        $schedules = ClassSchedule::where('subject_assignment_id', $assignment->id)->get();
        $this->assertCount(3, $schedules);
        $this->assertEqualsCanonicalizing(
            ['Monday', 'Wednesday', 'Friday'],
            $schedules->pluck('day_of_week')->all()
        );
    }

    public function test_inline_assign_teacher_creates_or_updates_teaching_load(): void
    {
        $subject = Subject::create([
            'code'        => 'ENG-3',
            'name'        => 'English 3',
            'grade_level' => 'Grade 3',
        ]);

        $response = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.curriculum.assign-teacher'), [
                'subject_id'     => $subject->id,
                'school_year_id' => $this->schoolYear->id,
                'teacher_id'     => $this->teacher->id,
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('subject_assignments', [
            'subject_id'     => $subject->id,
            'school_year_id' => $this->schoolYear->id,
            'teacher_id'     => $this->teacher->id,
            'grade_level'    => 'Grade 3',
        ]);
    }

    public function test_inline_store_schedule_detects_room_and_teacher_conflicts(): void
    {
        $subject1 = Subject::create([
            'code'        => 'MATH-4',
            'name'        => 'Mathematics 4',
            'grade_level' => 'Grade 4',
        ]);

        $subject2 = Subject::create([
            'code'        => 'FIL-4',
            'name'        => 'Filipino 4',
            'grade_level' => 'Grade 4',
        ]);

        // Schedule Subject 1 on Monday 08:00 - 09:00 in Room 201
        $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.curriculum.store-schedule'), [
                'subject_id'     => $subject1->id,
                'school_year_id' => $this->schoolYear->id,
                'teacher_id'     => $this->teacher->id,
                'days_of_week'   => ['Monday'],
                'start_time'     => '08:00',
                'end_time'       => '09:00',
                'room'           => 'Room 201',
            ]);

        // Attempt to schedule Subject 2 with overlapping time on Monday in same Room 201
        $conflictResponse = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.curriculum.store-schedule'), [
                'subject_id'     => $subject2->id,
                'school_year_id' => $this->schoolYear->id,
                'teacher_id'     => $this->teacher->id,
                'days_of_week'   => ['Monday'],
                'start_time'     => '08:30',
                'end_time'       => '09:30',
                'room'           => 'Room 201',
            ]);

        $conflictResponse->assertSessionHasErrors('schedule_conflict');
    }

    public function test_copy_from_school_year_clones_loads_and_schedules(): void
    {
        $nextSy = SchoolYear::create([
            'name'       => '2027-2028',
            'start_date' => '2027-06-01',
            'end_date'   => '2028-03-31',
            'is_current' => false,
        ]);

        $subject = Subject::create([
            'code'        => 'ROBO-1',
            'name'        => 'Robotics 1',
            'grade_level' => 'Grade 1',
        ]);

        $assignment = SubjectAssignment::create([
            'subject_id'     => $subject->id,
            'teacher_id'     => $this->teacher->id,
            'grade_level'    => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
        ]);

        ClassSchedule::create([
            'subject_assignment_id' => $assignment->id,
            'day_of_week'           => 'Friday',
            'start_time'            => '13:00:00',
            'end_time'              => '14:00:00',
            'room'                  => 'Lab 1',
        ]);

        $response = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.curriculum.copy-year'), [
                'source_school_year_id' => $this->schoolYear->id,
                'target_school_year_id' => $nextSy->id,
                'include_schedules'     => 1,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $clonedAssignment = SubjectAssignment::where('subject_id', $subject->id)
            ->where('school_year_id', $nextSy->id)
            ->first();
        $this->assertNotNull($clonedAssignment);
        $this->assertEquals($this->teacher->id, $clonedAssignment->teacher_id);
        $this->assertCount(1, $clonedAssignment->schedules);
    }

    public function test_shared_venues_like_canteen_and_ground_floor_allow_multiple_overlapping_classes_without_room_conflict(): void
    {
        $teacher2 = User::factory()->create([
            'name'      => 'Teacher Juan Dela Cruz',
            'role'      => 'teacher',
            'is_active' => true,
        ]);

        Classroom::create([
            'room_number' => 'Canteen',
            'building'    => 'Main Academic Building - Ground Floor',
            'is_shared'   => true,
            'capacity'    => 60,
            'status'      => 'active',
        ]);

        Classroom::create([
            'room_number' => 'Ground Floor',
            'building'    => 'Main Academic Building - Ground Floor',
            'is_shared'   => true,
            'capacity'    => 80,
            'status'      => 'active',
        ]);

        $peGrade1 = Subject::create([
            'code'        => 'PE-G1',
            'name'        => 'PE & Health 1',
            'grade_level' => 'Grade 1',
        ]);

        $peGrade2 = Subject::create([
            'code'        => 'PE-G2',
            'name'        => 'PE & Health 2',
            'grade_level' => 'Grade 2',
        ]);

        // Schedule Grade 1 in Canteen on Monday 09:00 - 10:00
        $res1 = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.curriculum.store-schedule'), [
                'subject_id'     => $peGrade1->id,
                'school_year_id' => $this->schoolYear->id,
                'teacher_id'     => $this->teacher->id,
                'days_of_week'   => ['Monday'],
                'start_time'     => '09:00',
                'end_time'       => '10:00',
                'room'           => 'Canteen',
            ]);

        $res1->assertSessionHasNoErrors();

        // Schedule Grade 2 in Canteen at the EXACT SAME TIME (Monday 09:00 - 10:00) with Teacher 2 -> Should NOT conflict!
        $res2 = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.curriculum.store-schedule'), [
                'subject_id'     => $peGrade2->id,
                'school_year_id' => $this->schoolYear->id,
                'teacher_id'     => $teacher2->id,
                'days_of_week'   => ['Monday'],
                'start_time'     => '09:00',
                'end_time'       => '10:00',
                'room'           => 'Canteen',
            ]);

        $res2->assertSessionHasNoErrors();
        $res2->assertSessionHas('success');
        $this->assertEquals(2, ClassSchedule::where('room', 'Canteen')->count());
    }

    public function test_room_management_can_create_and_toggle_shared_for_everyone_mode(): void
    {
        $createRes = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.rooms.store'), [
                'room_number' => 'Covered Court',
                'building'    => 'Campus Grounds',
                'is_shared'   => 1,
                'capacity'    => 120,
                'status'      => 'active',
                'notes'       => 'Open court for all grade levels.',
            ]);

        $createRes->assertRedirect(route('admin.rooms.index'));
        $room = Classroom::where('room_number', 'Covered Court')->first();
        $this->assertNotNull($room);
        $this->assertTrue($room->is_shared);
        $this->assertTrue(ClassSchedule::isSharedVenue('Covered Court'));

        // Toggle to Exclusive (is_shared = false)
        $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.rooms.toggle-shared', $room));

        $this->assertFalse($room->fresh()->is_shared);
        $this->assertFalse(ClassSchedule::isSharedVenue('Covered Court'));
    }

    public function test_arrival_time_or_routine_schedule_allows_null_teacher_without_conflict(): void
    {
        // Grade 1 Arrival Time with null teacher_id via Quick Setup
        $res1 = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.curriculum.quick-setup'), [
                'subject_mode'   => 'new',
                'name'           => 'Arrival Time',
                'grade_level'    => 'Grade 1',
                'school_year_id' => $this->schoolYear->id,
                'teacher_id'     => null,
                'days_of_week'   => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'start_time'     => '07:00',
                'end_time'       => '07:30',
                'room'           => 'Ground Floor',
            ]);

        $res1->assertSessionHasNoErrors();
        $res1->assertSessionHas('success');

        // Grade 2 Arrival Time at the exact same time (07:00 - 07:30) also with null teacher_id
        $res2 = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.curriculum.quick-setup'), [
                'subject_mode'   => 'new',
                'name'           => 'Arrival Time',
                'grade_level'    => 'Grade 2',
                'school_year_id' => $this->schoolYear->id,
                'teacher_id'     => null,
                'days_of_week'   => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'start_time'     => '07:00',
                'end_time'       => '07:30',
                'room'           => 'Ground Floor',
            ]);

        $res2->assertSessionHasNoErrors();
        $res2->assertSessionHas('success');

        $nullTeacherAssignments = SubjectAssignment::whereNull('teacher_id')->get();
        $this->assertCount(2, $nullTeacherAssignments);
    }

    public function test_multi_grade_bible_study_combined_class_with_same_teacher_succeeds_without_conflict(): void
    {
        // Create Bible Study across Grade 1, Grade 2, and Grade 3 in ONE step with the same teacher at Friday 08:00-09:00
        $res = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.curriculum.quick-setup'), [
                'subject_mode'   => 'new',
                'name'           => 'Bible Study',
                'grade_levels'   => ['Grade 1', 'Grade 2', 'Grade 3'],
                'school_year_id' => $this->schoolYear->id,
                'teacher_id'     => $this->teacher->id,
                'days_of_week'   => ['Friday'],
                'start_time'     => '08:00',
                'end_time'       => '09:00',
                'room'           => 'Ground Floor',
            ]);

        $res->assertSessionHasNoErrors();
        $res->assertSessionHas('success');

        // Verify all 3 grades received their own Bible Study subject, teaching load, and Friday 08:00-09:00 schedule
        $bibleSubjects = Subject::where('name', 'Bible Study')->get();
        $this->assertCount(3, $bibleSubjects);

        $bibleSchedules = ClassSchedule::whereHas('subjectAssignment', function ($q) {
            $q->where('teacher_id', $this->teacher->id);
        })->where('day_of_week', 'Friday')->get();
        $this->assertCount(3, $bibleSchedules);

        // Verify that scheduling the SAME teacher for a DIFFERENT subject (e.g. Mathematics) at Friday 08:00-09:00 STILL blocks as a true conflict
        $conflictRes = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.curriculum.quick-setup'), [
                'subject_mode'   => 'new',
                'name'           => 'Mathematics',
                'grade_levels'   => ['Grade 4'],
                'school_year_id' => $this->schoolYear->id,
                'teacher_id'     => $this->teacher->id,
                'days_of_week'   => ['Friday'],
                'start_time'     => '08:00',
                'end_time'       => '09:00',
                'room'           => 'Room 201',
            ]);

        $conflictRes->assertSessionHasErrors('schedule_conflict');
    }

    public function test_quick_setup_creates_academic_subject_with_explicit_classification(): void
    {
        $res = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.curriculum.quick-setup'), [
                'subject_mode'   => 'new',
                'name'           => 'Christian Living Education',
                'is_subject'     => '1',
                'grade_levels'   => ['Grade 1'],
                'school_year_id' => $this->schoolYear->id,
                'teacher_id'     => $this->teacher->id,
                'days_of_week'   => ['Tuesday'],
                'start_time'     => '09:00',
                'end_time'       => '10:00',
                'room'           => 'Room 101',
            ]);

        $res->assertSessionHasNoErrors();
        $res->assertSessionHas('success');

        $subject = Subject::where('name', 'Christian Living Education')->where('grade_level', 'Grade 1')->first();
        $this->assertNotNull($subject);
        $this->assertTrue((bool)$subject->is_subject);
        $this->assertTrue($subject->isAcademicSubject());
    }

    public function test_quick_setup_creates_non_academic_routine_period_with_explicit_classification(): void
    {
        $res = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.curriculum.quick-setup'), [
                'subject_mode'   => 'new',
                'name'           => 'Morning Arrival & Inspection',
                'is_subject'     => '0',
                'grade_levels'   => ['Grade 1', 'Grade 2'],
                'school_year_id' => $this->schoolYear->id,
                'teacher_id'     => null,
                'days_of_week'   => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
                'start_time'     => '07:30',
                'end_time'       => '08:00',
                'room'           => 'Ground Floor',
            ]);

        $res->assertSessionHasNoErrors();
        $res->assertSessionHas('success');

        $subjects = Subject::where('name', 'Morning Arrival & Inspection')->get();
        $this->assertCount(2, $subjects);
        foreach ($subjects as $s) {
            $this->assertFalse((bool)$s->is_subject);
            $this->assertFalse($s->isAcademicSubject());
        }
    }

    public function test_quick_setup_updates_classification_on_existing_subject(): void
    {
        $existing = Subject::create([
            'code'        => 'BIBLE-G1',
            'name'        => 'Bible Class',
            'grade_level' => 'Grade 1',
            'is_subject'  => false,
        ]);
        $this->assertFalse((bool)$existing->is_subject);

        // Re-run quick setup with is_subject = 1
        $res = $this->actingAs($this->admin)
            ->withSession(['webauthn_verified' => true])
            ->post(route('admin.curriculum.quick-setup'), [
                'subject_mode'   => 'new',
                'name'           => 'Bible Class',
                'is_subject'     => '1',
                'grade_levels'   => ['Grade 1'],
                'school_year_id' => $this->schoolYear->id,
            ]);

        $res->assertSessionHasNoErrors();
        $res->assertSessionHas('success');

        $existing->refresh();
        $this->assertTrue((bool)$existing->is_subject);
    }
}

