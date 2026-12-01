<?php

namespace Tests\Feature\Admin;

use App\Models\CalendarEvent;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\Student;
use App\Models\User;
use App\Services\Analytics\ML\DocumentRequestModelTrainer;
use App\Services\DocumentRequestPredictionService;
use App\Services\DocumentWorkingDayService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DocumentRequestPredictiveAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected DocumentWorkingDayService $workingDayService;
    protected DocumentRequestPredictionService $predictionService;
    protected DocumentRequestModelTrainer $modelTrainer;

    protected ?string $savedModel = null;
    protected ?string $savedMeta = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workingDayService = app(DocumentWorkingDayService::class);
        $this->modelTrainer = app(DocumentRequestModelTrainer::class);
        $this->predictionService = app(DocumentRequestPredictionService::class);

        // Temporarily stash any production model so unit tier tests run isolated
        $modelPath = storage_path('app/' . DocumentRequestModelTrainer::MODEL_PATH);
        $metaPath = storage_path('app/' . DocumentRequestModelTrainer::METADATA_PATH);

        if (file_exists($modelPath)) {
            $this->savedModel = file_get_contents($modelPath);
            @unlink($modelPath);
        }
        if (file_exists($metaPath)) {
            $this->savedMeta = file_get_contents($metaPath);
            @unlink($metaPath);
        }
    }

    protected function tearDown(): void
    {
        $modelPath = storage_path('app/' . DocumentRequestModelTrainer::MODEL_PATH);
        $metaPath = storage_path('app/' . DocumentRequestModelTrainer::METADATA_PATH);

        if ($this->savedModel !== null) {
            @file_put_contents($modelPath, $this->savedModel);
        } else {
            @unlink($modelPath);
        }

        if ($this->savedMeta !== null) {
            @file_put_contents($metaPath, $this->savedMeta);
        } else {
            @unlink($metaPath);
        }

        parent::tearDown();
    }

    public function test_working_day_service_skips_weekends_and_calendar_holidays(): void
    {
        // Friday Nov 13, 2026
        $friday = Carbon::create(2026, 11, 13, 9, 0, 0);

        // Monday Nov 16, 2026 is a holiday
        CalendarEvent::create([
            'title' => 'Special School Holiday',
            'start_date' => '2026-11-16',
            'end_date' => '2026-11-16',
            'type' => 'holiday',
            'is_no_class' => true,
        ]);
        $this->workingDayService->refreshEvents();

        // 1 working day from Friday should land on Tuesday Nov 17, 2026 (skipping Sat 14, Sun 15, Mon 16)
        $target = $this->workingDayService->addWorkingDays($friday, 1);
        $this->assertEquals('2026-11-17', $target->format('Y-m-d'));

        // 2 working days from Friday should land on Wednesday Nov 18, 2026
        $target2 = $this->workingDayService->addWorkingDays($friday, 2);
        $this->assertEquals('2026-11-18', $target2->format('Y-m-d'));
    }

    public function test_tracking_number_auto_generates_on_model_creation(): void
    {
        $student = Student::create([
            'student_number' => 'STU-2026-777',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'grade_level' => 'Grade 10',
            'enrollment_status' => 'enrolled',
        ]);

        $type = DocumentType::create([
            'name' => 'Good Moral Certificate',
            'processing_days' => 2,
            'fee_amount' => 50,
            'is_active' => true,
        ]);

        $request = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $type->id,
            'purpose' => 'Transfer',
            'quantity' => 1,
            'status' => 'pending',
            'fee_amount' => 50,
        ]);

        $this->assertNotEmpty($request->tracking_number);
        $this->assertStringStartsWith('DOC-' . date('Y') . '-', $request->tracking_number);
    }

    public function test_tier1_baseline_prediction_uses_document_type_processing_days(): void
    {
        $student = Student::create([
            'student_number' => 'STU-2026-888',
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'grade_level' => 'Grade 5',
            'enrollment_status' => 'enrolled',
        ]);

        $type = DocumentType::create([
            'name' => 'Certificate of Enrollment',
            'processing_days' => 3,
            'fee_amount' => 50,
            'is_active' => true,
            'daily_capacity' => null, // No capacity queue adjustment
        ]);

        // Monday Nov 9, 2026
        $submission = Carbon::create(2026, 11, 9, 10, 0, 0);

        $prediction = $this->predictionService->predict($type, $submission, 1);

        $this->assertEquals(DocumentRequestPredictionService::METHOD_BASELINE, $prediction['prediction_method']);
        $this->assertEquals(3.0, $prediction['predicted_processing_days']);
        // Monday + 3 working days = Thursday Nov 12, 2026
        $this->assertEquals('2026-11-12', $prediction['predicted_claim_date']->format('Y-m-d'));
    }

    public function test_tier2_workload_adjusted_prediction_accounts_for_daily_capacity_and_queue(): void
    {
        $student = Student::create([
            'student_number' => 'STU-2026-999',
            'first_name' => 'Mark',
            'last_name' => 'Smith',
            'grade_level' => 'Grade 8',
            'enrollment_status' => 'enrolled',
        ]);

        $type = DocumentType::create([
            'name' => 'Form 137 Transcript',
            'processing_days' => 2,
            'daily_capacity' => 2, // 2 per day
            'workload_adjustment_enabled' => true,
            'fee_amount' => 150,
            'is_active' => true,
        ]);

        // Monday Nov 9, 2026
        $submission = Carbon::create(2026, 11, 9, 10, 0, 0);

        // Seed 4 pending requests submitted earlier in the morning
        for ($i = 0; $i < 4; $i++) {
            $req = DocumentRequest::create([
                'student_id' => $student->id,
                'document_type_id' => $type->id,
                'purpose' => 'Evaluation',
                'quantity' => 1,
                'status' => 'pending',
                'fee_amount' => 150,
            ]);
            $req->created_at = $submission->copy()->subMinutes(30 - $i);
            $req->save();
        }

        // Active ahead = 4. Daily capacity = 2. Queue days = ceil(4/2) = 2 days.
        // Base days = 2. Total days = 2 + 2 = 4 working days.
        $prediction = $this->predictionService->predict($type, $submission, 1);

        $this->assertEquals(DocumentRequestPredictionService::METHOD_WORKLOAD_ADJUSTED, $prediction['prediction_method']);
        $this->assertEquals(4, $prediction['active_ahead']);
        $this->assertEquals(2, $prediction['queue_days']);
        $this->assertEquals(4.0, $prediction['predicted_processing_days']);
        // Monday Nov 9 + 4 working days = Friday Nov 13, 2026
        $this->assertEquals('2026-11-13', $prediction['predicted_claim_date']->format('Y-m-d'));
    }

    public function test_tier3_historical_median_prediction_activates_when_ten_completed_records_exist(): void
    {
        $student = Student::create([
            'student_number' => 'STU-2026-101',
            'first_name' => 'Alice',
            'last_name' => 'Walker',
            'grade_level' => 'Grade 6',
            'enrollment_status' => 'enrolled',
        ]);

        $type = DocumentType::create([
            'name' => 'Diploma Certified Copy',
            'processing_days' => 5, // Baseline is 5 days
            'daily_capacity' => null,
            'fee_amount' => 100,
            'is_active' => true,
        ]);

        // Seed 10 completed requests with actual duration of 2 working days
        for ($i = 0; $i < 10; $i++) {
            $start = Carbon::create(2026, 10, 5 + $i, 8, 0, 0);
            $ready = $this->workingDayService->addWorkingDays($start, 2);

            $req = DocumentRequest::create([
                'student_id' => $student->id,
                'document_type_id' => $type->id,
                'purpose' => 'Employment',
                'quantity' => 1,
                'status' => 'ready',
                'fee_amount' => 100,
                'processing_started_at' => $start,
                'ready_at' => $ready,
            ]);
            $req->created_at = $start;
            $req->save();
        }

        // Wednesday Nov 11, 2026
        $submission = Carbon::create(2026, 11, 11, 9, 0, 0);

        $prediction = $this->predictionService->predict($type, $submission, 1);

        $this->assertEquals(DocumentRequestPredictionService::METHOD_HISTORICAL, $prediction['prediction_method']);
        // Historical median should be 2.0 days instead of baseline 5 days
        $this->assertEquals(2.0, $prediction['predicted_processing_days']);
        // Wednesday Nov 11 + 2 working days = Friday Nov 13, 2026
        $this->assertEquals('2026-11-13', $prediction['predicted_claim_date']->format('Y-m-d'));
    }

    public function test_rubix_ml_training_and_tier4_regression_inference(): void
    {
        $student = Student::create([
            'student_number' => 'STU-2026-202',
            'first_name' => 'Rubix',
            'last_name' => 'Tester',
            'grade_level' => 'Grade 11',
            'enrollment_status' => 'enrolled',
        ]);

        $type = DocumentType::create([
            'name' => 'Certificate of Graduation',
            'processing_days' => 5,
            'fee_amount' => 200,
            'is_active' => true,
        ]);

        // Clean any existing test model file
        @unlink(storage_path('app/' . DocumentRequestModelTrainer::MODEL_PATH));
        @unlink(storage_path('app/' . DocumentRequestModelTrainer::METADATA_PATH));

        // Seed 16 completed records (above minimum 15)
        for ($i = 0; $i < 16; $i++) {
            $start = Carbon::create(2026, 9, 1, 9, 0, 0)->addDays($i);
            $duration = ($i % 2 === 0) ? 2 : 3;
            $ready = $this->workingDayService->addWorkingDays($start, $duration);

            $req = DocumentRequest::create([
                'student_id' => $student->id,
                'document_type_id' => $type->id,
                'purpose' => 'Passport Requirement',
                'quantity' => 1,
                'status' => 'ready',
                'fee_amount' => 200,
                'processing_started_at' => $start,
                'ready_at' => $ready,
            ]);
            $req->created_at = $start;
            $req->save();
        }

        // Train model
        $metrics = $this->modelTrainer->train();
        $this->assertArrayHasKey('mae', $metrics);
        $this->assertArrayHasKey('accuracy_rate', $metrics);
        $this->assertTrue($this->modelTrainer->isModelAvailable());

        // Prediction should now utilize Tier 4: RUBIX_ML_REGRESSION
        $submission = Carbon::create(2026, 11, 10, 10, 0, 0); // Tuesday
        $prediction = $this->predictionService->predict($type, $submission, 1);

        $this->assertEquals(DocumentRequestPredictionService::METHOD_RUBIX_ML, $prediction['prediction_method']);
        $this->assertGreaterThan(0.0, $prediction['predicted_processing_days']);
        $this->assertNotNull($prediction['predicted_claim_date']);

        // Clean up test model artifact
        @unlink(storage_path('app/' . DocumentRequestModelTrainer::MODEL_PATH));
        @unlink(storage_path('app/' . DocumentRequestModelTrainer::METADATA_PATH));
    }

    public function test_admin_can_view_document_hub_with_six_kpis_and_capacity_modal(): void
    {
        $admin = User::create([
            'name' => 'Registrar Admin',
            'first_name' => 'Registrar',
            'last_name' => 'Admin',
            'email' => 'registrar@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);

        $student = Student::create([
            'student_number' => 'STU-2026-303',
            'first_name' => 'Emma',
            'last_name' => 'Watson',
            'grade_level' => 'Grade 12',
            'enrollment_status' => 'enrolled',
        ]);

        $type = DocumentType::create([
            'name' => 'Transcript of Records (Form 137)',
            'processing_days' => 3,
            'daily_capacity' => 4,
            'fee_amount' => 120,
            'is_active' => true,
        ]);

        $request = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $type->id,
            'purpose' => 'College Application',
            'quantity' => 1,
            'status' => 'pending',
            'fee_amount' => 120,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.documents.index'));

        $response->assertStatus(200);
        $response->assertSee('Official Document Requests');
        $response->assertSee('Total Requests');
        $response->assertSee('Pending Queue');
        $response->assertSee('Processing');
        $response->assertSee('Ready for Claim');
        $response->assertSee('Released');
        $response->assertSee('Delayed Requests');
        $response->assertSee('Capacity Settings');
        $response->assertSee('Predictive Analytics');
        $response->assertSee($request->tracking_number);
    }

    public function test_admin_status_transitions_record_immutable_lifecycle_timestamps(): void
    {
        $admin = User::create([
            'name' => 'Registrar Admin',
            'first_name' => 'Registrar',
            'last_name' => 'Admin',
            'email' => 'registrar2@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);

        $student = Student::create([
            'student_number' => 'STU-2026-404',
            'first_name' => 'Daniel',
            'last_name' => 'Radcliffe',
            'grade_level' => 'Grade 11',
            'enrollment_status' => 'enrolled',
        ]);

        $type = DocumentType::create([
            'name' => 'Certificate of Good Moral',
            'processing_days' => 2,
            'fee_amount' => 50,
            'is_active' => true,
        ]);

        $request = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $type->id,
            'purpose' => 'Scholarship',
            'quantity' => 1,
            'status' => 'pending',
            'fee_amount' => 50,
        ]);

        $this->assertNull($request->processing_started_at);
        $this->assertNull($request->ready_at);
        $this->assertNull($request->released_at);

        // Step 1: Transition to processing
        $this->actingAs($admin)->put(route('admin.documents.update', $request), [
            'status' => 'processing',
            'is_paid' => '1',
        ]);

        $request->refresh();
        $this->assertEquals('processing', $request->status);
        $this->assertNotNull($request->processing_started_at);
        $firstStartedAt = $request->processing_started_at;

        // Step 2: Transition to ready
        $this->actingAs($admin)->put(route('admin.documents.update', $request), [
            'status' => 'ready',
            'is_paid' => '1',
        ]);

        $request->refresh();
        $this->assertEquals('ready', $request->status);
        $this->assertNotNull($request->ready_at);
        // Processing started at must not be overwritten!
        $this->assertEquals($firstStartedAt->timestamp, $request->processing_started_at->timestamp);

        // Step 3: Transition to released
        $this->actingAs($admin)->put(route('admin.documents.update', $request), [
            'status' => 'released',
            'is_paid' => '1',
        ]);

        $request->refresh();
        $this->assertEquals('released', $request->status);
        $this->assertNotNull($request->released_at);
    }

    public function test_admin_can_override_claim_date_with_reason_and_delay_note(): void
    {
        $admin = User::create([
            'name' => 'Registrar Admin',
            'first_name' => 'Registrar',
            'last_name' => 'Admin',
            'email' => 'registrar3@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);

        $student = Student::create([
            'student_number' => 'STU-2026-505',
            'first_name' => 'Rupert',
            'last_name' => 'Grint',
            'grade_level' => 'Grade 10',
            'enrollment_status' => 'enrolled',
        ]);

        $type = DocumentType::create([
            'name' => 'Certified True Copy of Card',
            'processing_days' => 2,
            'fee_amount' => 75,
            'is_active' => true,
        ]);

        $request = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $type->id,
            'purpose' => 'Evaluation',
            'quantity' => 1,
            'status' => 'pending',
            'fee_amount' => 75,
            'predicted_claim_date' => '2026-11-16',
        ]);

        $this->actingAs($admin)->put(route('admin.documents.update', $request), [
            'status' => 'processing',
            'admin_claim_date' => '2026-11-20',
            'prediction_override_reason' => 'Signatory principal on official DepEd seminar',
            'delay_reason' => 'Pending dry seal replacement',
            'is_paid' => '1',
        ]);

        $request->refresh();
        $this->assertEquals('2026-11-20', $request->admin_claim_date->format('Y-m-d'));
        // Original prediction preserved
        $this->assertEquals('2026-11-16', $request->predicted_claim_date->format('Y-m-d'));
        $this->assertEquals('Signatory principal on official DepEd seminar', $request->prediction_override_reason);
        $this->assertEquals('Pending dry seal replacement', $request->delay_reason);
    }

    public function test_admin_can_update_document_type_capacity_settings(): void
    {
        $admin = User::create([
            'name' => 'Registrar Admin',
            'first_name' => 'Registrar',
            'last_name' => 'Admin',
            'email' => 'registrar4@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);

        $type = DocumentType::create([
            'name' => 'Certified True Copy of Diploma',
            'processing_days' => 3,
            'daily_capacity' => null,
            'workload_adjustment_enabled' => false,
            'fee_amount' => 100,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('admin.documents.types.update', $type), [
            'processing_days' => 4,
            'daily_capacity' => 5,
            'workload_adjustment_enabled' => '1',
            'fee_amount' => 120,
        ]);

        $response->assertRedirect(route('admin.documents.index'));

        $type->refresh();
        $this->assertEquals(4, $type->processing_days);
        $this->assertEquals(5, $type->daily_capacity);
        $this->assertTrue($type->workload_adjustment_enabled);
        $this->assertEquals(120.0, (float) $type->fee_amount);
    }

    public function test_admin_can_view_document_predictive_analytics_dashboard_and_export_csv(): void
    {
        $admin = User::create([
            'name' => 'Analytics Admin',
            'first_name' => 'Analytics',
            'last_name' => 'Admin',
            'email' => 'analytics@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);

        $student = Student::create([
            'student_number' => 'STU-2026-606',
            'first_name' => 'Hermione',
            'last_name' => 'Granger',
            'grade_level' => 'Grade 12',
            'enrollment_status' => 'enrolled',
        ]);

        $type = DocumentType::create([
            'name' => 'Certificate of Honors & Awards',
            'processing_days' => 2,
            'daily_capacity' => 3,
            'fee_amount' => 60,
            'is_active' => true,
        ]);

        $req = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $type->id,
            'purpose' => 'Scholarship Application',
            'quantity' => 1,
            'status' => 'ready',
            'fee_amount' => 60,
            'predicted_processing_days' => 2.0,
            'predicted_claim_date' => '2026-11-13',
            'processing_started_at' => Carbon::create(2026, 11, 11, 9, 0, 0),
            'ready_at' => Carbon::create(2026, 11, 13, 14, 0, 0),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.analytics.document-requests'));
        $response->assertStatus(200);
        $response->assertSee('Document Request Predictive Analytics');
        $response->assertSee('Avg Processing Duration');
        $response->assertSee('Prediction Error (MAE)');
        $response->assertSee('Queue Workload Index');
        $response->assertSee('Rubix ML Regressor Console');
        $response->assertSee('Predictive Claiming Schedule');

        // CSV Export
        $csvResponse = $this->actingAs($admin)->get(route('admin.analytics.document-requests.export'));
        $csvResponse->assertStatus(200);
        $this->assertStringContainsString('text/csv', $csvResponse->headers->get('content-type'));
    }
}
