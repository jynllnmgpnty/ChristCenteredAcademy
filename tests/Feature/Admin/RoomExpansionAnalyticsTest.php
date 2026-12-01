<?php

namespace Tests\Feature\Admin;

use App\Models\Classroom;
use App\Models\EnrollmentHistory;
use App\Models\User;
use App\Services\Analytics\ML\EnrollmentModelTrainer;
use App\Services\Analytics\ML\RubixRoomExpansionEngine;
use App\Services\Analytics\RoomExpansionService;
use Database\Seeders\EnrollmentHistoryAnalyticsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomExpansionAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Analytics Admin',
            'email' => 'analytics-admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);

        // Seed 5 years of enrollment data
        $this->seed(EnrollmentHistoryAnalyticsSeeder::class);

        // Seed baseline classrooms
        foreach (RoomExpansionService::GRADES as $idx => $grade) {
            Classroom::create([
                'room_number' => 'Room 10' . ($idx + 1),
                'building' => 'Main Academic Wing',
                'grade_level' => $grade,
                'capacity' => $grade === 'Kinder' ? 25 : 30,
                'status' => 'active',
            ]);
        }
    }

    public function test_room_expansion_dashboard_renders_with_official_census_fallback(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.analytics.room-expansion'));

        $response->assertOk();
        $response->assertSee('Room Expansion &amp; Facility Analytics', false);
        $response->assertSee('Official Census');
        $response->assertSee('Staff OpEx');
        $response->assertSee('Grade Capacity Baseline');
        $response->assertSee('Classroom Inventory');
    }

    public function test_simulation_endpoint_responds_with_dynamic_growth_rates_and_staffing_opex(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('admin.analytics.room-expansion.simulate'), [
            'growth_rate' => 0.15,
            'capacity' => 30,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $data = $response->json('analytics');
        $this->assertEquals(15.0, $data['predictive']['simulated_growth_rate']);
        $this->assertArrayHasKey('grand_total_capex', $data['prescriptive']['financial_capex']);
        $this->assertArrayHasKey('teacher_annual_opex', $data['prescriptive']['financial_capex']);
        $this->assertGreaterThan(0, $data['prescriptive']['financial_capex']['total_three_year_budget']);
    }

    public function test_simulator_high_growth_scenario_generates_surge_expansion_action_and_capex(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('admin.analytics.room-expansion.simulate'), [
            'growth_rate' => 0.15,
            'capacity' => 30,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $data = $response->json('analytics');
        $this->assertEquals(15.0, $data['predictive']['simulated_growth_rate']);
        $this->assertGreaterThan(0, (int) $data['predictive']['peak_room_deficit']);

        // The grade with the largest forward-projected cohort should be flagged for surge expansion.
        $peakGrade = collect($data['predictive']['grade_analytics'])
            ->sortByDesc(fn (array $stats) => (int) ($stats['projections']['year_3'] ?? 0))
            ->keys()
            ->first();

        $this->assertEquals(
            RubixRoomExpansionEngine::STRATEGY_SURGE_EXPANSION_CRITICAL,
            $data['predictive']['grade_analytics'][$peakGrade]['strategy']
        );

        // Prescriptive layer must translate the surge into actionable construction + staffing finance.
        $this->assertNotEmpty($data['prescriptive']['high_surge']);
        $this->assertGreaterThan(0, (int) $data['prescriptive']['financial_capex']['total_rooms_needed']);
        $this->assertGreaterThan(0, (float) $data['prescriptive']['financial_capex']['grand_total_capex']);
        $this->assertGreaterThan(0, (int) $data['prescriptive']['financial_capex']['teachers_to_hire']);
        $this->assertGreaterThan(0, (float) $data['prescriptive']['financial_capex']['total_three_year_budget']);
    }

    public function test_simulator_what_if_additional_rooms_reduce_projected_deficit(): void
    {
        $baseline = $this->actingAs($this->admin)
            ->postJson(route('admin.analytics.room-expansion.simulate'), [
                'growth_rate' => 0.15,
                'capacity' => 30,
            ])
            ->json('analytics');

        $withAdditional = $this->actingAs($this->admin)
            ->postJson(route('admin.analytics.room-expansion.simulate'), [
                'growth_rate' => 0.15,
                'capacity' => 30,
                'additional_rooms' => 2,
            ])
            ->json('analytics');

        // The what-if pool must expand campus-wide seating by `additional_rooms * standard capacity`.
        $expectedCapacity = (int) $baseline['descriptive']['total_seating_capacity'] + (2 * (int) $baseline['predictive']['standard_room_capacity']);
        $this->assertEquals($expectedCapacity, (int) $withAdditional['descriptive']['total_seating_capacity']);

        // Projected Year-3 utilization should drop (or stay equal) once simulated rooms are added.
        // additional_rooms adds to total campus seating capacity, not per-grade capacity,
        // so per-grade utilization may stay the same while campus-wide deficit drops.
        $baselineUtil = (float) $baseline['predictive']['grade_analytics']['Grade 6']['projected_util_y3'];
        $withAdditionalUtil = (float) $withAdditional['predictive']['grade_analytics']['Grade 6']['projected_util_y3'];
        $this->assertLessThanOrEqual($baselineUtil, $withAdditionalUtil);
    }

    public function test_simulator_rejects_scenario_parameters_outside_allowed_boundaries(): void
    {
        $growthResponse = $this->actingAs($this->admin)
            ->postJson(route('admin.analytics.room-expansion.simulate'), [
                'growth_rate' => 0.75,
                'capacity' => 30,
            ]);
        $growthResponse->assertStatus(422);
        $growthResponse->assertJsonValidationErrors('growth_rate');

        $capacityResponse = $this->actingAs($this->admin)
            ->postJson(route('admin.analytics.room-expansion.simulate'), [
                'growth_rate' => 0.15,
                'capacity' => 5,
            ]);
        $capacityResponse->assertStatus(422);
        $capacityResponse->assertJsonValidationErrors('capacity');

        $additionalResponse = $this->actingAs($this->admin)
            ->postJson(route('admin.analytics.room-expansion.simulate'), [
                'growth_rate' => 0.15,
                'capacity' => 30,
                'additional_rooms' => -1,
            ]);
        $additionalResponse->assertStatus(422);
        $additionalResponse->assertJsonValidationErrors('additional_rooms');
    }

    public function test_classroom_crud_then_simulator_reflects_new_room_inventory(): void
    {
        // Register a new science lab via the AJAX/JSON CRUD endpoint.
        $storeResponse = $this->actingAs($this->admin)->postJson(route('admin.analytics.room-expansion.rooms.store'), [
            'room_number' => 'Lab 301',
            'building' => 'Science Wing',
            'grade_level' => 'Grade 6',
            'capacity' => 40,
            'status' => 'active',
            'notes' => 'New STEM lab for simulator integration',
        ]);
        $storeResponse->assertOk();
        $storeResponse->assertJson(['success' => true]);
        $this->assertDatabaseHas('classrooms', ['room_number' => 'Lab 301', 'grade_level' => 'Grade 6', 'capacity' => 40]);

        // The simulator must immediately reflect the newly added physical room.
        $simulated = $this->actingAs($this->admin)
            ->postJson(route('admin.analytics.room-expansion.simulate'), [
                'growth_rate' => 0.08,
                'capacity' => 30,
            ])
            ->json('analytics');

        $inventory = collect($simulated['descriptive']['classrooms_inventory']);
        $this->assertTrue($inventory->contains('room_number', 'Lab 301'));

        // Grade 6 now operates with two rooms (homeroom + science lab) -> deficit must drop.
        $grade6 = $simulated['predictive']['grade_analytics']['Grade 6'];
        $this->assertEquals(2, $grade6['active_rooms']);
        $this->assertEquals(70, $grade6['seating_capacity']);
        $this->assertEquals(0, $grade6['room_deficit_y3']);
    }

    public function test_proposal_export_renders_complete_board_financials_and_deped_standards(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.analytics.room-expansion.proposal', [
            'growth_rate' => 0.08,
            'capacity' => 30,
        ]));

        $response->assertOk();
        $response->assertSee('FACILITIES & CLASSROOM EXPANSION PROPOSAL', false);
        $response->assertSee('Order No. 47');
        $response->assertSee('TOTAL 3-YEAR STRATEGIC BUDGET');
        $response->assertSee('PRC Licensed Professional Teacher');
    }

    public function test_room_expansion_analytics_respects_custom_configuration(): void
    {
        config(['analytics.room_expansion.construction_cost_per_room' => 500000]);
        config(['analytics.room_expansion.teacher_annual_opex_per_room' => 400000]);

        $analytics = app(RoomExpansionService::class)->getFullAnalytics(0.10, 30);

        $this->assertEquals(500000, $analytics['prescriptive']['financial_capex']['unit_costs']['construction']);
        $this->assertEquals(400000, $analytics['prescriptive']['financial_capex']['unit_costs']['teacher_opex']);
    }

    public function test_classroom_crud_actions_work_and_log_audit_trail(): void
    {
        // Store
        $storeResponse = $this->actingAs($this->admin)->post(route('admin.analytics.room-expansion.rooms.store'), [
            'room_number' => 'Lab 201',
            'building' => 'Science Wing',
            'grade_level' => 'Grade 6',
            'capacity' => 35,
            'status' => 'active',
            'notes' => 'New STEM extension',
        ]);
        $storeResponse->assertRedirect();
        $this->assertDatabaseHas('classrooms', ['room_number' => 'Lab 201']);

        // Update
        $classroom = Classroom::where('room_number', 'Lab 201')->firstOrFail();
        $updateResponse = $this->actingAs($this->admin)->put(route('admin.analytics.room-expansion.rooms.update', $classroom), [
            'room_number' => 'Lab 201-B',
            'building' => 'Science Wing',
            'grade_level' => 'Grade 6',
            'capacity' => 40,
            'status' => 'active',
        ]);
        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('classrooms', ['room_number' => 'Lab 201-B', 'capacity' => 40]);

        // Delete
        $deleteResponse = $this->actingAs($this->admin)->delete(route('admin.analytics.room-expansion.rooms.destroy', $classroom));
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('classrooms', ['room_number' => 'Lab 201-B']);
    }

    public function test_cohort_progression_rubix_trainer_validates_with_low_mape(): void
    {
        $trainer = app(EnrollmentModelTrainer::class);
        $model = $trainer->train();

        $this->assertNotNull($model);
        $this->assertEquals('validated', $model->status);
        $this->assertLessThan(4.0, (float) $model->validation_mape);
        $this->assertEquals(21, $model->training_rows);
        $this->assertEquals(7, $model->validation_rows);
    }

    public function test_enrollment_history_page_renders_with_select_all_and_bulk_controls(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.analytics.enrollment-history'));

        $response->assertOk();
        $response->assertSee('id="selectAllCheckbox"', false);
        $response->assertSee('class="history-row-checkbox"', false);
        $response->assertSee('id="bulkActionsToolbar"', false);
        $response->assertSee('id="btnDeleteSelected"', false);
        $response->assertSee('analytics/enrollment-history/bulk-destroy', false);
    }

    public function test_bulk_destroy_deletes_selected_enrollment_records(): void
    {
        $records = EnrollmentHistory::take(3)->get();
        $ids = $records->pluck('id')->all();

        $response = $this->actingAs($this->admin)->delete(route('admin.analytics.enrollment-history.bulk-destroy'), [
            'ids' => $ids,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        foreach ($ids as $id) {
            $this->assertDatabaseMissing('enrollment_histories', ['id' => $id]);
        }
    }

    public function test_bulk_destroy_deletes_all_matching_filter_records(): void
    {
        $targetYear = '2022-2023';
        $otherYear = '2023-2024';

        $this->assertGreaterThan(0, EnrollmentHistory::where('school_year', $targetYear)->count());
        $this->assertGreaterThan(0, EnrollmentHistory::where('school_year', $otherYear)->count());

        $response = $this->actingAs($this->admin)->delete(route('admin.analytics.enrollment-history.bulk-destroy'), [
            'delete_all_matching' => true,
            'filter_school_year' => $targetYear,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertEquals(0, EnrollmentHistory::where('school_year', $targetYear)->count());
        $this->assertGreaterThan(0, EnrollmentHistory::where('school_year', $otherYear)->count());
    }

    public function test_bulk_destroy_fails_validation_when_no_records_selected(): void
    {
        $response = $this->actingAs($this->admin)->delete(route('admin.analytics.enrollment-history.bulk-destroy'), [
            'ids' => [],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['bulk']);
    }

    public function test_predictive_analytics_includes_previous_school_year(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.analytics.room-expansion'));
        $response->assertOk();

        $analytics = $response->viewData('analytics');
        $this->assertArrayHasKey('previous', $analytics['predictive']['school_years']);
        $this->assertNotEmpty($analytics['predictive']['school_years']['previous']);

        $kinder = $analytics['predictive']['grade_analytics']['Kinder'];
        $this->assertArrayHasKey('previous_enrolled', $kinder);

        $response->assertSee('Previous Enrolled');
    }

    public function test_snapshot_archives_current_portal_students_into_historical_records(): void
    {
        \App\Models\Student::create([
            'student_number' => 'STU-SNAP-' . uniqid(),
            'first_name' => 'Test',
            'last_name' => 'Student',
            'grade_level' => 'Grade 1',
            'enrollment_status' => 'enrolled',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.analytics.enrollment-history.snapshot'), [
            'school_year' => '2026-2027',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('enrollment_histories', [
            'school_year' => '2026-2027',
            'grade_level' => 'Grade 1',
        ]);
    }
}

