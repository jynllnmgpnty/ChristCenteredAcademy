<?php

namespace Database\Seeders;

use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\Student;
use App\Models\User;
use App\Services\DocumentRequestPredictionService;
use App\Services\DocumentWorkingDayService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DocumentRequestPredictiveAnalyticsSeeder extends Seeder
{
    /**
     * Seed realistic historical and active document request dump data for Rubix ML training & testing.
     */
    public function run(): void
    {
        $workingDayService = app(DocumentWorkingDayService::class);
        $predictionService = app(DocumentRequestPredictionService::class);

        // 1. Configure baseline daily capacities on Document Types
        $typesData = [
            'Form 137 / SF10' => ['processing_days' => 5, 'daily_capacity' => 3, 'workload_adjustment_enabled' => true, 'fee_amount' => 150.00],
            'Certificate of Good Moral Character' => ['processing_days' => 2, 'daily_capacity' => 6, 'workload_adjustment_enabled' => true, 'fee_amount' => 50.00],
            'Certificate of Enrollment' => ['processing_days' => 1, 'daily_capacity' => 10, 'workload_adjustment_enabled' => true, 'fee_amount' => 50.00],
            'Report Card (Form 138)' => ['processing_days' => 3, 'daily_capacity' => 4, 'workload_adjustment_enabled' => true, 'fee_amount' => 100.00],
        ];

        foreach ($typesData as $name => $attrs) {
            DocumentType::updateOrCreate(['name' => $name], $attrs);
        }

        $documentTypes = DocumentType::all();
        $students = Student::all();

        if ($students->isEmpty()) {
            return;
        }

        $adminUser = User::where('role', 'admin')->first();
        $adminId = $adminUser?->id;

        // Sample realistic purposes
        $purposes = [
            'Transfer to another educational institution',
            'College / University admission requirement',
            'Application for Provincial Academic Scholarship',
            'DFA Apostille / Passport requirement',
            'Embassy Tourist Visa documentation',
            'Employment & Part-time work verification',
            'DSWD 4Ps Compliance submission',
            'ESC / DepEd Subsidy documentation',
            'Insurance policy beneficiary claim',
        ];

        // 2. Generate 28 Completed Historical Records (Training Corpus for Rubix ML)
        $now = now();
        $seededCount = 0;

        for ($i = 28; $i >= 1; $i--) {
            $student = $students->random();
            $docType = $documentTypes->random();

            // Submission date spaced over the last 60 days
            $submissionDate = $now->copy()->subDays($i * 2 + rand(0, 2))->startOfDay()->addHours(rand(8, 14));
            
            // Turnaround duration in working days (between 1 and 4 days based on type)
            $expectedDuration = max(1, (int) round(($docType->processing_days ?? 2) + rand(-1, 1)));
            
            // Advance working days
            $startedAt = $submissionDate->copy()->addHours(rand(1, 4));
            $readyAt = $workingDayService->addWorkingDays($startedAt, $expectedDuration)->addHours(rand(9, 15));
            $releasedAt = $workingDayService->addWorkingDays($readyAt, rand(0, 2))->addHours(rand(10, 16));

            $quantity = rand(1, 3);
            $feeAmount = (float) $docType->fee_amount * $quantity;

            // Generate prediction
            $predictedWorkingDays = $expectedDuration;
            $predictedClaimDate = $workingDayService->addWorkingDays($submissionDate, $predictedWorkingDays);

            $method = ($i % 3 === 0) ? DocumentRequestPredictionService::METHOD_WORKLOAD_ADJUSTED : DocumentRequestPredictionService::METHOD_BASELINE;

            $hasOverride = ($i % 7 === 0);
            $adminClaimDate = $hasOverride ? $workingDayService->addWorkingDays($predictedClaimDate, rand(1, 2)) : null;
            $overrideReason = $hasOverride ? 'Principal on official division DepEd seminar; physical signature queued' : null;

            $hasDelay = ($i % 9 === 0);
            $delayReason = $hasDelay ? 'Verification from previous junior high school archives required manual confirmation' : null;

            $status = ($i % 5 === 0) ? 'ready' : 'released';

            $req = DocumentRequest::create([
                'student_id' => $student->id,
                'document_type_id' => $docType->id,
                'purpose' => $purposes[array_rand($purposes)],
                'quantity' => $quantity,
                'status' => $status,
                'fee_amount' => $feeAmount,
                'is_paid' => true,
                'predicted_processing_days' => (float) $predictedWorkingDays,
                'predicted_claim_date' => $predictedClaimDate,
                'prediction_method' => $method,
                'prediction_generated_at' => $submissionDate,
                'admin_claim_date' => $adminClaimDate,
                'prediction_override_reason' => $overrideReason,
                'delay_reason' => $delayReason,
                'processed_by' => $adminId,
                'processing_started_at' => $startedAt,
                'ready_at' => $readyAt,
                'released_at' => ($status === 'released') ? $releasedAt : null,
                'remarks' => 'Completed via standard registrar verification workflow.',
            ]);

            // Set timestamps safely
            $req->created_at = $submissionDate;
            $req->updated_at = $releasedAt;
            $req->save();

            $seededCount++;
        }

        // 3. Generate 6 Active Requests Currently in Processing
        for ($j = 1; $j <= 6; $j++) {
            $student = $students->random();
            $docType = $documentTypes->random();
            $submissionDate = $now->copy()->subDays(rand(1, 3))->startOfDay()->addHours(rand(8, 14));
            $startedAt = $submissionDate->copy()->addHours(2);
            $quantity = rand(1, 2);

            $prediction = $predictionService->predict($docType, $submissionDate, $quantity);

            $req = DocumentRequest::create([
                'student_id' => $student->id,
                'document_type_id' => $docType->id,
                'purpose' => $purposes[array_rand($purposes)],
                'quantity' => $quantity,
                'status' => 'processing',
                'fee_amount' => (float) $docType->fee_amount * $quantity,
                'is_paid' => true,
                'predicted_processing_days' => $prediction['predicted_processing_days'],
                'predicted_claim_date' => $prediction['predicted_claim_date'],
                'prediction_method' => $prediction['prediction_method'],
                'prediction_generated_at' => $prediction['prediction_generated_at'],
                'processed_by' => $adminId,
                'processing_started_at' => $startedAt,
                'remarks' => 'Documents printed and awaiting official dry seal certification.',
            ]);

            $req->created_at = $submissionDate;
            $req->save();
        }

        // 4. Generate 6 Pending Requests in Queue
        for ($k = 1; $k <= 6; $k++) {
            $student = $students->random();
            $docType = $documentTypes->random();
            $submissionDate = $now->copy()->subHours($k * 3);
            $quantity = 1;

            $prediction = $predictionService->predict($docType, $submissionDate, $quantity);

            $req = DocumentRequest::create([
                'student_id' => $student->id,
                'document_type_id' => $docType->id,
                'purpose' => $purposes[array_rand($purposes)],
                'quantity' => $quantity,
                'status' => 'pending',
                'fee_amount' => (float) $docType->fee_amount * $quantity,
                'is_paid' => ($k % 2 === 0),
                'predicted_processing_days' => $prediction['predicted_processing_days'],
                'predicted_claim_date' => $prediction['predicted_claim_date'],
                'prediction_method' => $prediction['prediction_method'],
                'prediction_generated_at' => $prediction['prediction_generated_at'],
                'remarks' => 'Submitted online; awaiting verification and queue assignment.',
            ]);

            $req->created_at = $submissionDate;
            $req->save();
        }

        // 5. Generate 2 Explicit Delayed Requests for Delayed KPI testing
        for ($m = 1; $m <= 2; $m++) {
            $student = $students->random();
            $docType = $documentTypes->random();
            $submissionDate = $now->copy()->subDays(8);
            $startedAt = $submissionDate->copy()->addHours(2);
            $overdueTargetDate = $now->copy()->subDays(2); // Passed target date

            $req = DocumentRequest::create([
                'student_id' => $student->id,
                'document_type_id' => $docType->id,
                'purpose' => 'Transfer Clearance Requirement',
                'quantity' => 1,
                'status' => 'processing',
                'fee_amount' => (float) $docType->fee_amount,
                'is_paid' => true,
                'predicted_processing_days' => 3.0,
                'predicted_claim_date' => $overdueTargetDate,
                'prediction_method' => DocumentRequestPredictionService::METHOD_BASELINE,
                'prediction_generated_at' => $submissionDate,
                'delay_reason' => 'Pending library clearance book return and lost card settlement affidavit',
                'processed_by' => $adminId,
                'processing_started_at' => $startedAt,
            ]);

            $req->created_at = $submissionDate;
            $req->save();
        }
    }
}

