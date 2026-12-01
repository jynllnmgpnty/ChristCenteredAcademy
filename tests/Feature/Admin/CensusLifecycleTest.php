<?php

namespace Tests\Feature\Admin;

use App\Models\AnalyticsModel;
use App\Models\Classroom;
use App\Models\EnrollmentHistory;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use App\Services\Analytics\ML\EnrollmentModelTrainer;
use App\Services\Analytics\RoomExpansionService;
use Database\Seeders\EnrollmentHistoryAnalyticsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CensusLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $currentSchoolYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'              => 'Super Administrator',
            'first_name'        => 'Super',
            'last_name'         => 'Admin',
            'email'             => 'superadmin@example.com',
            'password'          => bcrypt('Password123!'),
            'role'              => 'admin',
            'admin_role'        => 'super_admin',
            'admin_permissions' => ['*'],
            'is_active'         => true,
        ]);

        $this->currentSchoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        // Seed classrooms for all grades
        foreach (RoomExpansionService::GRADES as $idx => $grade) {
            Classroom::create([
                'room_number' => 'Room 20' . ($idx + 1),
                'building'    => 'Main Academic Wing',
                'grade_level' => $grade,
                'capacity'    => 30,
                'status'      => 'active',
            ]);
        }
    }

    public function test_manual_legacy_census_creation_sets_provenance_and_archived_fields(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.analytics.enrollment-history.store'), [
            'school_year'        => '2023-2024',
            'grade_level'        => 'Grade 1',
            'enrolled_count'     => 42,
            'new_enrollees'      => 40,
            'retained_count'     => 2,
            'transfer_in_count'  => 1,
            'transfer_out_count' => 0,
            'dropped_count'      => 0,
            'graduated_count'    => 0,
            'section_count'      => 2,
            'room_count'         => 2,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $record = EnrollmentHistory::where('school_year', '2023-2024')
            ->where('grade_level', 'Grade 1')
            ->first();

        $this->assertNotNull($record);
        $this->assertEquals(EnrollmentHistory::SOURCE_MANUAL_LEGACY, $record->source_type);
        $this->assertTrue($record->isLegacy());
        $this->assertFalse($record->isSystemArchived());
        $this->assertEquals($this->admin->email, $record->archived_by);
        $this->assertNotNull($record->archived_at);
        $this->assertEquals(42, $record->enrolled_count);
    }

    public function test_manual_legacy_census_creation_allows_null_or_empty_optional_counts_defaulting_to_zero(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.analytics.enrollment-history.store'), [
            'school_year'        => '2022-2023',
            'grade_level'        => 'Grade 1',
            'enrolled_count'     => 20,
            'new_enrollees'      => 1,
            'retained_count'     => 2,
            'transfer_in_count'  => 4,
            'dropped_count'      => null, // Simulated empty form input converted to null by middleware
            'section_count'      => 1,
            'room_count'         => 1,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $record = EnrollmentHistory::where('school_year', '2022-2023')
            ->where('grade_level', 'Grade 1')
            ->first();

        $this->assertNotNull($record);
        $this->assertSame(0, $record->dropped_count);
        $this->assertSame(0, $record->transfer_out_count);
        $this->assertSame(0, $record->graduated_count);
        $this->assertSame(20, $record->enrolled_count);
    }

    public function test_manual_legacy_creation_rejects_active_current_school_year(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.analytics.enrollment-history.store'), [
            'school_year'        => '2026-2027', // The active school year
            'grade_level'        => 'Grade 1',
            'enrolled_count'     => 50,
            'new_enrollees'      => 50,
            'retained_count'     => 0,
            'transfer_in_count'  => 0,
            'transfer_out_count' => 0,
            'dropped_count'      => 0,
            'graduated_count'    => 0,
            'section_count'      => 2,
            'room_count'         => 2,
        ]);

        $response->assertSessionHasErrors('school_year');
        $this->assertDatabaseMissing('enrollment_histories', [
            'school_year' => '2026-2027',
            'grade_level' => 'Grade 1',
        ]);
    }

    public function test_csv_import_marks_rows_as_legacy_import_and_protects_current_active_year(): void
    {
        $csvContent = implode("\n", [
            'school_year,grade_level,enrolled_count,new_enrollees,retained_count,transfer_in_count,transfer_out_count,dropped_count,graduated_count,section_count,room_count',
            '2022-2023,Grade 1,35,35,0,0,0,0,0,1,1',
            '2023-2024,Grade 2,38,3,35,0,0,0,0,1,1',
            '2026-2027,Grade 3,999,0,0,0,0,0,0,1,1', // Should be skipped to protect active year
        ]);

        $file = UploadedFile::fake()->createWithContent('census.csv', $csvContent);

        $response = $this->actingAs($this->admin)->post(route('admin.analytics.enrollment-history.import'), [
            'file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Past years should be imported with source_type = legacy_import
        $pastRecord = EnrollmentHistory::where('school_year', '2022-2023')->where('grade_level', 'Grade 1')->first();
        $this->assertNotNull($pastRecord);
        $this->assertEquals(EnrollmentHistory::SOURCE_LEGACY_IMPORT, $pastRecord->source_type);
        $this->assertEquals($this->admin->email, $pastRecord->archived_by);

        // Active year row (2026-2027) should be protected and skipped
        $activeYearRecord = EnrollmentHistory::where('school_year', '2026-2027')->where('grade_level', 'Grade 3')->first();
        $this->assertNull($activeYearRecord);
    }

    public function test_snapshot_archives_live_operational_students_and_retrains_ml(): void
    {
        // Seed historical census baseline so Rubix ML trainer has enough data
        $this->seed(EnrollmentHistoryAnalyticsSeeder::class);

        // Create active enrolled students for current school year
        for ($i = 1; $i <= 15; $i++) {
            Student::create([
                'student_number'    => 'STU-ACT-K' . $i,
                'first_name'        => 'Kinder',
                'last_name'         => 'Student ' . $i,
                'grade_level'       => 'Kinder',
                'enrollment_status' => 'enrolled',
                'school_year_id'    => $this->currentSchoolYear->id,
            ]);
        }

        for ($i = 1; $i <= 20; $i++) {
            Student::create([
                'student_number'    => 'STU-ACT-G1-' . $i,
                'first_name'        => 'G1',
                'last_name'         => 'Student ' . $i,
                'grade_level'       => 'Grade 1',
                'enrollment_status' => 'enrolled',
                'school_year_id'    => $this->currentSchoolYear->id,
            ]);
        }

        $response = $this->actingAs($this->admin)->post(route('admin.analytics.enrollment-history.snapshot'), [
            'school_year' => '2026-2027',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Assert database has system_archived record for 2026-2027
        $kinderHistory = EnrollmentHistory::where('school_year', '2026-2027')
            ->where('grade_level', 'Kinder')
            ->first();

        $this->assertNotNull($kinderHistory);
        $this->assertEquals(15, $kinderHistory->enrolled_count);
        $this->assertEquals(EnrollmentHistory::SOURCE_SYSTEM_ARCHIVED, $kinderHistory->source_type);
        $this->assertTrue($kinderHistory->isSystemArchived());
        $this->assertEquals($this->admin->email, $kinderHistory->archived_by);

        $grade1History = EnrollmentHistory::where('school_year', '2026-2027')
            ->where('grade_level', 'Grade 1')
            ->first();

        $this->assertNotNull($grade1History);
        $this->assertEquals(20, $grade1History->enrolled_count);
        $this->assertEquals(EnrollmentHistory::SOURCE_SYSTEM_ARCHIVED, $grade1History->source_type);

        // Assert model was trained and activated
        $activeModel = AnalyticsModel::where('model_type', EnrollmentModelTrainer::MODEL_TYPE)
            ->where('status', 'active')
            ->first();

        $this->assertNotNull($activeModel);
    }

    public function test_activating_new_school_year_automatically_snapshots_outgoing_year(): void
    {
        $this->seed(EnrollmentHistoryAnalyticsSeeder::class);

        // Create 25 Grade 2 students in outgoing year
        for ($i = 1; $i <= 25; $i++) {
            Student::create([
                'student_number'    => 'STU-SY-G2-' . $i,
                'first_name'        => 'Student',
                'last_name'         => 'Two ' . $i,
                'grade_level'       => 'Grade 2',
                'enrollment_status' => 'enrolled',
                'school_year_id'    => $this->currentSchoolYear->id,
            ]);
        }

        // Activate new school year 2027-2028
        $response = $this->actingAs($this->admin)->post(route('admin.school-years.store'), [
            'name'       => '2027-2028',
            'start_date' => '2027-08-01',
            'end_date'   => '2028-05-31',
            'is_current' => 1,
        ]);

        $response->assertRedirect(route('admin.school-years.index'));

        // Check outgoing 2026-2027 is now archived as system_archived
        $archivedG2 = EnrollmentHistory::where('school_year', '2026-2027')
            ->where('grade_level', 'Grade 2')
            ->first();

        $this->assertNotNull($archivedG2);
        $this->assertEquals(25, $archivedG2->enrolled_count);
        $this->assertEquals(EnrollmentHistory::SOURCE_SYSTEM_ARCHIVED, $archivedG2->source_type);
        $this->assertTrue($archivedG2->isSystemArchived());
    }

    public function test_bulk_destroy_respects_filter_source_type(): void
    {
        EnrollmentHistory::create([
            'school_year'    => '2023-2024',
            'grade_level'    => 'Grade 1',
            'enrolled_count' => 30,
            'source_type'    => EnrollmentHistory::SOURCE_LEGACY_IMPORT,
            'archived_at'    => now(),
        ]);

        EnrollmentHistory::create([
            'school_year'    => '2023-2024',
            'grade_level'    => 'Grade 2',
            'enrolled_count' => 28,
            'source_type'    => EnrollmentHistory::SOURCE_SYSTEM_ARCHIVED,
            'archived_at'    => now(),
        ]);

        $response = $this->actingAs($this->admin)->delete(route('admin.analytics.enrollment-history.bulk-destroy'), [
            'delete_all_matching' => 1,
            'filter_school_year'  => '2023-2024',
            'filter_source_type'  => EnrollmentHistory::SOURCE_LEGACY_IMPORT,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Only legacy_import should be deleted; system_archived must remain
        $this->assertDatabaseMissing('enrollment_histories', [
            'school_year' => '2023-2024',
            'grade_level' => 'Grade 1',
        ]);

        $this->assertDatabaseHas('enrollment_histories', [
            'school_year' => '2023-2024',
            'grade_level' => 'Grade 2',
            'source_type' => EnrollmentHistory::SOURCE_SYSTEM_ARCHIVED,
        ]);
    }

    public function test_census_ui_renders_live_operational_monitor_and_provenance_badges(): void
    {
        $this->seed(EnrollmentHistoryAnalyticsSeeder::class);

        // Add an enrolled student
        Student::create([
            'student_number'    => 'STU-UI-001',
            'first_name'        => 'UI',
            'last_name'         => 'Student',
            'grade_level'       => 'Kinder',
            'enrollment_status' => 'enrolled',
            'school_year_id'    => $this->currentSchoolYear->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.analytics.enrollment-history'));

        $response->assertOk();
        $response->assertSee('LIVE OPERATIONAL ROSTER');
        $response->assertSee('Real-Time Student Census');
        $response->assertSee('Authoritative ground-truth', false);
        $response->assertSee('Snapshot &amp; Archive Current Term', false);
        $response->assertSee('All Data Sources');
        $response->assertSee('Legacy Import (CSV)');
        $response->assertSee('Manual Legacy');
        $response->assertSee('System Archived');
    }

    public function test_trainer_successfully_trains_on_three_school_years_dataset(): void
    {
        // Populate exactly 3 school years with standard grade cohorts (DepEd baseline)
        $grades = RoomExpansionService::GRADES;
        $threeYears = ['2023-2024', '2024-2025', '2025-2026'];

        foreach ($threeYears as $yIdx => $sy) {
            foreach ($grades as $gIdx => $grade) {
                EnrollmentHistory::create([
                    'school_year'        => $sy,
                    'grade_level'        => $grade,
                    'enrolled_count'     => 25 + ($yIdx * 2) + $gIdx,
                    'new_enrollees'      => $grade === 'Kinder' ? 25 : 2,
                    'retained_count'     => 1,
                    'transfer_in_count'  => 1,
                    'transfer_out_count' => 0,
                    'dropped_count'      => 0,
                    'section_count'      => 1,
                    'room_count'         => 1,
                    'source_type'        => EnrollmentHistory::SOURCE_LEGACY_IMPORT,
                ]);
            }
        }

        $trainer = app(EnrollmentModelTrainer::class);
        $model = $trainer->train();

        $this->assertNotNull($model);
        $this->assertEquals('validated', $model->status);
        $this->assertGreaterThan(0, $model->training_rows);
        $this->assertGreaterThan(0, $model->validation_rows);
        $this->assertNotNull($model->validation_mape);
    }

    public function test_active_school_year_census_syncs_and_calibrates_from_previous_data(): void
    {
        $this->seed(EnrollmentHistoryAnalyticsSeeder::class);

        // Add 5 enrolled students in Grade 3 in current school year
        for ($i = 1; $i <= 5; $i++) {
            Student::create([
                'student_number'    => 'STU-ACT-' . $i,
                'first_name'        => 'Active' . $i,
                'last_name'         => 'Student',
                'grade_level'       => 'Grade 3',
                'enrollment_status' => 'enrolled',
                'school_year_id'    => $this->currentSchoolYear->id,
            ]);
        }

        $response = $this->actingAs($this->admin)->get(route('admin.analytics.enrollment-history'));
        $response->assertOk();

        // Verify active school year 2026-2027 Grade 3 census row is synced and calibrated
        $activeG3 = EnrollmentHistory::where('school_year', '2026-2027')
            ->where('grade_level', 'Grade 3')
            ->first();

        $this->assertNotNull($activeG3);
        $this->assertEquals(5, $activeG3->enrolled_count);
        $this->assertGreaterThan(0, $activeG3->retained_count);
        $this->assertEquals(1, $activeG3->section_count);
        $this->assertEquals(1, $activeG3->room_count);

        // Verify UI renders the active year badge and grade counts
        $response->assertSee('Live Active S.Y.');
        $response->assertSee('5');
    }
}
