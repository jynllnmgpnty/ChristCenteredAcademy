<?php

namespace Tests\Feature;

use App\Models\ParentRecord;
use App\Models\Student;
use App\Models\SubjectAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ChatUserActiveStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_is_online_detection_logic(): void
    {
        $user = User::factory()->create([
            'role' => 'parent',
            'is_active' => true,
            'last_seen_at' => null,
        ]);

        // 1. Without recent activity, user is offline/inactive
        $this->assertFalse($user->isOnline());
        $this->assertEquals('Inactive', $user->active_status);

        // 2. With recent last_seen_at (within 3 minutes), user is online/active
        $user->last_seen_at = now()->subMinute();
        $user->save();
        $this->assertTrue($user->isOnline());
        $this->assertEquals('Active', $user->active_status);

        // 3. With last_seen_at older than 3 minutes, user is inactive
        $user->last_seen_at = now()->subMinutes(10);
        $user->save();
        $this->assertFalse($user->isOnline());
        $this->assertEquals('Inactive', $user->active_status);

        // 4. Cache online presence marks user online
        Cache::put('user-online-' . $user->id, true, now()->addMinutes(3));
        $this->assertTrue($user->isOnline());
        $this->assertEquals('Active', $user->active_status);

        // 5. Deactivated user (is_active = false) is always inactive
        $user->is_active = false;
        $user->save();
        $this->assertFalse($user->isOnline());
        $this->assertEquals('Inactive', $user->active_status);
    }

    public function test_activity_middleware_updates_last_seen_and_cache(): void
    {
        $user = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
            'last_seen_at' => null,
        ]);

        $this->actingAs($user)->get(route('teacher.messages.index'));

        $this->assertTrue(Cache::has('user-online-' . $user->id));
        $user->refresh();
        $this->assertNotNull($user->last_seen_at);
        $this->assertTrue($user->isOnline());
    }

    public function test_teacher_messages_shows_accurate_active_and_inactive_parent_indicator(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
        ]);

        $activeParent = User::factory()->create([
            'name' => 'Active Parent User',
            'role' => 'parent',
            'is_active' => true,
            'last_seen_at' => now(),
        ]);
        Cache::put('user-online-' . $activeParent->id, true, now()->addMinutes(3));

        $inactiveParent = User::factory()->create([
            'name' => 'Inactive Parent User',
            'role' => 'parent',
            'is_active' => true,
            'last_seen_at' => now()->subHours(2),
        ]);
        Cache::forget('user-online-' . $inactiveParent->id);

        // View inbox with active parent selected
        $responseActive = $this->actingAs($teacher)->get(route('teacher.messages.index', ['parent_id' => $activeParent->id]));
        $responseActive->assertOk();
        $responseActive->assertSee('Active Parent User');
        $responseActive->assertSee('Inactive Parent User');

        // Check active and inactive indicator classes in HTML
        $responseActive->assertSee('dot-status online', false);
        $responseActive->assertSee('dot-status offline', false);
        $responseActive->assertSee('status-badge online', false);
        $responseActive->assertSee('Active', false);

        // View inbox with inactive parent selected
        $responseInactive = $this->actingAs($teacher)->get(route('teacher.messages.index', ['parent_id' => $inactiveParent->id]));
        $responseInactive->assertOk();
        $responseInactive->assertSee('status-badge offline', false);
        $responseInactive->assertSee('Inactive', false);
    }

    public function test_parent_messages_shows_accurate_active_and_inactive_faculty_indicator(): void
    {
        $parentUser = User::factory()->create([
            'role' => 'parent',
            'is_active' => true,
        ]);
        $parentRecord = ParentRecord::create([
            'user_id' => $parentUser->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'phone' => '09123456789',
        ]);

        $student = Student::create([
            'student_number' => 'STU-2026-TEST1',
            'first_name' => 'Carlo',
            'last_name' => 'Doe',
            'grade_level' => 'Grade 1',
            'enrollment_status' => 'enrolled',
        ]);
        $parentRecord->students()->attach($student->id, ['relationship' => 'father']);

        $activeTeacher = User::factory()->create([
            'name' => 'Active Teacher Member',
            'first_name' => 'Active',
            'last_name' => 'Teacher',
            'role' => 'teacher',
            'is_active' => true,
            'last_seen_at' => now(),
        ]);
        Cache::put('user-online-' . $activeTeacher->id, true, now()->addMinutes(3));

        $inactiveTeacher = User::factory()->create([
            'name' => 'Inactive Teacher Member',
            'first_name' => 'Inactive',
            'last_name' => 'Teacher',
            'role' => 'teacher',
            'is_active' => true,
            'last_seen_at' => now()->subDays(1),
        ]);
        Cache::forget('user-online-' . $inactiveTeacher->id);

        $schoolYear = \App\Models\SchoolYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date' => '2027-03-31',
            'is_current' => true,
        ]);

        $subject = \App\Models\Subject::create([
            'name' => 'Mathematics 1',
            'code' => 'MATH101',
            'grade_level' => 'Grade 1',
        ]);

        $subject2 = \App\Models\Subject::create([
            'name' => 'Science 1',
            'code' => 'SCI101',
            'grade_level' => 'Grade 1',
        ]);

        SubjectAssignment::create([
            'teacher_id' => $activeTeacher->id,
            'subject_id' => $subject->id,
            'school_year_id' => $schoolYear->id,
            'grade_level' => 'Grade 1',
        ]);
        SubjectAssignment::create([
            'teacher_id' => $inactiveTeacher->id,
            'subject_id' => $subject2->id,
            'school_year_id' => $schoolYear->id,
            'grade_level' => 'Grade 1',
        ]);

        // View parent inbox with active teacher selected
        $responseActive = $this->actingAs($parentUser)->get(route('parent.messages.index', ['teacher_id' => $activeTeacher->id]));
        $responseActive->assertOk();
        $responseActive->assertSee('Active Teacher Member');
        $responseActive->assertSee('Inactive Teacher Member');
        $responseActive->assertSee('dot-status online', false);
        $responseActive->assertSee('dot-status offline', false);
        $responseActive->assertSee('status-badge online', false);
        $responseActive->assertSee('Active', false);

        // View parent inbox with inactive teacher selected
        $responseInactive = $this->actingAs($parentUser)->get(route('parent.messages.index', ['teacher_id' => $inactiveTeacher->id]));
        $responseInactive->assertOk();
        $responseInactive->assertSee('status-badge offline', false);
        $responseInactive->assertSee('Inactive', false);
    }

    public function test_polling_returns_accurate_online_status_and_label(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
        ]);
        $parent = User::factory()->create([
            'role' => 'parent',
            'is_active' => true,
        ]);
        ParentRecord::create([
            'user_id' => $parent->id,
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'phone' => '09123456789',
        ]);

        // 1. Parent is online
        Cache::put('user-online-' . $parent->id, true, now()->addMinutes(3));
        $pollOnline = $this->actingAs($teacher)->getJson(route('teacher.messages.poll', ['parent_id' => $parent->id]));
        $pollOnline->assertOk()
            ->assertJson([
                'is_online' => true,
                'status_label' => 'Active',
            ]);

        // 2. Parent goes offline
        Cache::forget('user-online-' . $parent->id);
        $parent->last_seen_at = now()->subMinutes(10);
        $parent->save();

        $pollOffline = $this->actingAs($teacher)->getJson(route('teacher.messages.poll', ['parent_id' => $parent->id]));
        $pollOffline->assertOk()
            ->assertJson([
                'is_online' => false,
                'status_label' => 'Inactive',
            ]);

        // 3. Teacher polling by parent
        Cache::put('user-online-' . $teacher->id, true, now()->addMinutes(3));
        $parentPollOnline = $this->actingAs($parent)->getJson(route('parent.messages.poll', ['teacher_id' => $teacher->id]));
        $parentPollOnline->assertOk()
            ->assertJson([
                'is_online' => true,
                'status_label' => 'Active',
            ]);

        Cache::forget('user-online-' . $teacher->id);
        $teacher->last_seen_at = now()->subMinutes(15);
        $teacher->save();

        $parentPollOffline = $this->actingAs($parent)->getJson(route('parent.messages.poll', ['teacher_id' => $teacher->id]));
        $parentPollOffline->assertOk()
            ->assertJson([
                'is_online' => false,
                'status_label' => 'Inactive',
            ]);
    }

    public function test_logout_immediately_marks_user_offline(): void
    {
        $user = User::factory()->create([
            'role' => 'teacher',
            'is_active' => true,
            'last_seen_at' => now(),
        ]);
        Cache::put('user-online-' . $user->id, true, now()->addMinutes(3));

        $this->assertTrue($user->isOnline());

        $this->actingAs($user)->post(route('logout'));

        $this->assertFalse(Cache::has('user-online-' . $user->id));
        $user->refresh();
        $this->assertFalse($user->isOnline());
        $this->assertEquals('Inactive', $user->active_status);
    }
}
