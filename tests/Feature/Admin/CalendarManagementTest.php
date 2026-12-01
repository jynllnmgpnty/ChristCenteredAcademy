<?php

namespace Tests\Feature\Admin;

use App\Models\CalendarEvent;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected SchoolYear $schoolYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'admin_permissions' => ['*'],
            'is_active' => true,
        ]);

        $this->schoolYear = SchoolYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date' => '2027-04-30',
            'is_current' => true,
        ]);
    }

    public function test_admin_can_view_calendar_management_index(): void
    {
        CalendarEvent::create([
            'school_year_id' => $this->schoolYear->id,
            'title' => 'Independence Day',
            'description' => 'Regular national holiday',
            'start_date' => '2026-06-12',
            'type' => 'holiday',
            'is_no_class' => true,
            'school_days_count' => 0,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.calendar.index'));

        $response->assertStatus(200);
        $response->assertSee('Academic Calendar & Events Engine');
        $response->assertSee('Add Calendar Event');
        $response->assertSee('Independence Day');
        $response->assertSee('Edit');
        $response->assertSee('Delete');
    }

    public function test_admin_can_view_calendar_create_form(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.calendar.create'));

        $response->assertStatus(200);
        $response->assertSee('Add Calendar Event');
        $response->assertSee('Create Event');
        $response->assertSee('Cancel');
    }

    public function test_admin_can_create_calendar_event(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.calendar.store'), [
            'school_year_id' => $this->schoolYear->id,
            'title' => 'First Term Exams',
            'description' => 'Quarterly periodic examinations',
            'start_date' => '2026-08-10',
            'end_date' => '2026-08-12',
            'type' => 'exam',
            'is_no_class' => false,
            'school_days_count' => 3,
        ]);

        $response->assertRedirect(route('admin.calendar.index', ['school_year_id' => $this->schoolYear->id]));
        $this->assertDatabaseHas('calendar_events', [
            'title' => 'First Term Exams',
            'type' => 'exam',
            'school_days_count' => 3,
        ]);
    }

    public function test_admin_can_view_calendar_edit_form(): void
    {
        $event = CalendarEvent::create([
            'school_year_id' => $this->schoolYear->id,
            'title' => 'Faculty INSET',
            'start_date' => '2026-07-20',
            'type' => 'inset',
            'is_no_class' => true,
            'school_days_count' => 0,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.calendar.edit', $event));

        $response->assertStatus(200);
        $response->assertSee('Edit Calendar Event');
        $response->assertSee('Save Changes');
        $response->assertSee('Faculty INSET');
    }

    public function test_admin_can_update_calendar_event(): void
    {
        $event = CalendarEvent::create([
            'school_year_id' => $this->schoolYear->id,
            'title' => 'Midterm Review',
            'start_date' => '2026-09-15',
            'type' => 'event',
            'is_no_class' => false,
            'school_days_count' => 1,
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.calendar.update', $event), [
            'school_year_id' => $this->schoolYear->id,
            'title' => 'Updated Midterm Review',
            'start_date' => '2026-09-16',
            'type' => 'event',
            'is_no_class' => false,
            'school_days_count' => 1,
        ]);

        $response->assertRedirect(route('admin.calendar.index', ['school_year_id' => $this->schoolYear->id]));
        $this->assertDatabaseHas('calendar_events', [
            'id' => $event->id,
            'title' => 'Updated Midterm Review',
        ]);
    }

    public function test_admin_can_delete_calendar_event(): void
    {
        $event = CalendarEvent::create([
            'school_year_id' => $this->schoolYear->id,
            'title' => 'Cancelled Activity',
            'start_date' => '2026-10-01',
            'type' => 'event',
            'is_no_class' => false,
            'school_days_count' => 0,
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.calendar.destroy', $event));

        $response->assertRedirect(route('admin.calendar.index', ['school_year_id' => $this->schoolYear->id]));
        $this->assertDatabaseMissing('calendar_events', [
            'id' => $event->id,
        ]);
    }

    public function test_guest_cannot_access_calendar_management(): void
    {
        $response = $this->get(route('admin.calendar.index'));
        $response->assertRedirect(route('login', ['portal' => 'admin']));
    }
}
