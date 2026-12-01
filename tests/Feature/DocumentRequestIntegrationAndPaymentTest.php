<?php

namespace Tests\Feature;

use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\FeeStructure;
use App\Models\ParentRecord;
use App\Models\Payment;
use App\Models\PaymentChannel;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentRequestIntegrationAndPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $parentUser;
    private ParentRecord $parentRecord;
    private User $studentUser;
    private Student $student;
    private User $adminUser;
    private DocumentType $paidDocType;
    private DocumentType $freeDocType;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Setup Student
        $this->studentUser = User::create([
            'name' => 'Juan Dela Cruz',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'email' => 'juan.student@test.com',
            'password' => bcrypt('password'),
            'role' => 'student',
            'is_active' => true,
        ]);

        $this->student = Student::create([
            'user_id' => $this->studentUser->id,
            'student_number' => 'STU-2026-999',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'grade_level' => 'Grade 10',
            'enrollment_status' => 'enrolled',
        ]);

        // 2. Setup Parent
        $this->parentUser = User::create([
            'name' => 'Rosa Dela Cruz',
            'first_name' => 'Rosa',
            'last_name' => 'Dela Cruz',
            'email' => 'rosa.parent@test.com',
            'password' => bcrypt('password'),
            'role' => 'parent',
            'is_active' => true,
        ]);

        $this->parentRecord = ParentRecord::create([
            'user_id' => $this->parentUser->id,
            'first_name' => 'Rosa',
            'last_name' => 'Dela Cruz',
            'email' => 'rosa.parent@test.com',
        ]);

        $this->parentRecord->students()->attach($this->student->id, ['relationship' => 'Mother']);

        // 3. Setup Admin
        $this->adminUser = User::create([
            'name' => 'Admin User',
            'first_name' => 'System',
            'last_name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        // 4. Setup Document Types
        $this->paidDocType = DocumentType::create([
            'name' => 'Official Transcript of Records (OTR)',
            'description' => 'Complete academic record',
            'processing_days' => 3,
            'fee_amount' => 150.00,
            'is_active' => true,
        ]);

        $this->freeDocType = DocumentType::create([
            'name' => 'Certificate of Enrollment (COE)',
            'description' => 'Proof of active student enrollment',
            'processing_days' => 1,
            'fee_amount' => 0.00,
            'is_active' => true,
        ]);
    }

    public function test_parent_portal_form_displays_schedule_disclaimer_and_no_payment_method_selector(): void
    {
        $response = $this->actingAs($this->parentUser)->get(route('parent.documents.index'));

        $response->assertStatus(200);

        // Predictive claim disclaimer note in English
        $response->assertSee('Notice Regarding Claiming Schedule');
        $response->assertSee('Predictive Processing Analytics');
        $response->assertSee('Admin-Confirmed Release Schedule');

        // Payment method selector and channel directive boxes should be completely removed
        $response->assertDontSee('Select Payment Method');
        $response->assertDontSee('GCash E-Wallet');
        $response->assertDontSee('Online Banking');
        $response->assertDontSee('Must visit the school office');
    }

    public function test_parent_can_submit_request_without_payment_method_and_exact_fee_computation(): void
    {
        $futureDate = now()->addWeekdays(4)->format('Y-m-d');

        $response = $this->actingAs($this->parentUser)->post(route('parent.documents.store'), [
            'student_id' => $this->student->id,
            'document_type_id' => $this->paidDocType->id,
            'purpose' => 'College Admission Requirement',
            'quantity' => 2,
            'appointment_date' => $futureDate,
            'appointment_time' => '9:30 AM - 10:00 AM',
        ]);

        $response->assertRedirect(route('parent.documents.index', ['student_id' => $this->student->id]));

        $request = DocumentRequest::where('student_id', $this->student->id)->latest()->first();
        $this->assertNotNull($request);
        $this->assertEquals(2, $request->quantity);
        $this->assertEquals(300.00, (float) $request->fee_amount); // 150.00 * 2
        $this->assertEquals('cash', $request->payment_method);
        $this->assertNull($request->parent_payment_reference);
        $this->assertFalse($request->is_paid);
        $this->assertNotNull($request->predicted_claim_date);
        $this->assertNotNull($request->predicted_processing_days);
    }

    public function test_zero_fee_document_is_automatically_marked_as_paid(): void
    {
        $futureDate = now()->addWeekdays(3)->format('Y-m-d');

        $response = $this->actingAs($this->parentUser)->post(route('parent.documents.store'), [
            'student_id' => $this->student->id,
            'document_type_id' => $this->freeDocType->id,
            'purpose' => 'Scholarship Renewal',
            'quantity' => 2,
            'appointment_date' => $futureDate,
        ]);

        $response->assertRedirect(route('parent.documents.index', ['student_id' => $this->student->id]));

        $request = DocumentRequest::where('student_id', $this->student->id)->latest()->first();
        $this->assertNotNull($request);
        $this->assertEquals(0.00, (float) $request->fee_amount);
        $this->assertTrue($request->is_paid);
    }

    public function test_student_portal_displays_fee_and_predictive_schedule_disclaimer_without_channel_pills(): void
    {
        // Create request for student
        $docRequest = DocumentRequest::create([
            'student_id' => $this->student->id,
            'document_type_id' => $this->paidDocType->id,
            'purpose' => 'Passport Application',
            'quantity' => 2,
            'fee_amount' => 300.00,
            'is_paid' => false,
            'status' => 'processing',
            'predicted_processing_days' => 3.0,
            'predicted_claim_date' => now()->addDays(3),
            'prediction_method' => 'RUBIX_ML_REGRESSION',
        ]);

        $response = $this->actingAs($this->studentUser)->get(route('student.documents.index'));

        $response->assertStatus(200);
        $response->assertSee('₱ 300.00');
        $response->assertSee('UNPAID');
        $response->assertSee('Important Schedule Disclaimer');
        $response->assertSee('Predictive Turnaround Analytics');
        $response->assertSee('Admin / Registrar');
    }

    public function test_admin_portal_displays_fee_and_updates_on_cashier_payment_settlement(): void
    {
        $docRequest = DocumentRequest::create([
            'student_id' => $this->student->id,
            'document_type_id' => $this->paidDocType->id,
            'purpose' => 'Transfer Clearance',
            'quantity' => 1,
            'fee_amount' => 150.00,
            'is_paid' => false,
            'status' => 'pending',
            'predicted_processing_days' => 2.5,
            'predicted_claim_date' => now()->addDays(3),
            'prediction_method' => 'BASELINE',
        ]);

        // Admin views the fulfillment queue
        $response = $this->actingAs($this->adminUser)->get(route('admin.documents.index'));

        $response->assertStatus(200);
        $response->assertSee($docRequest->tracking_number);
        $response->assertSee('₱ 150.00');
        $response->assertSee('Unpaid (Cashier)');
        $response->assertDontSee('Assign Parent Payment Method');

        // Now simulate Cashier recording payment
        $payment = Payment::create([
            'student_id' => $this->student->id,
            'document_request_id' => $docRequest->id,
            'payment_category' => 'document_request',
            'amount' => 150.00,
            'payment_date' => now()->format('Y-m-d'),
            'payment_method' => 'cash',
            'status' => 'posted',
            'or_number' => 'OR-99881',
            'remarks' => 'Cashier settled document fee',
        ]);

        $docRequest->update([
            'is_paid' => true,
            'payment_id' => $payment->id,
            'status' => 'processing',
        ]);

        $this->assertTrue($docRequest->fresh()->is_paid);
        $this->assertEquals($payment->id, $docRequest->fresh()->payment_id);
        $this->assertTrue($docRequest->fresh()->isPrintable());

        // Admin view now reflects paid status and OR number
        $updatedResponse = $this->actingAs($this->adminUser)->get(route('admin.documents.index'));
        $updatedResponse->assertStatus(200);
        $updatedResponse->assertSee('OR #OR-99881');
    }

    public function test_parent_cannot_request_report_card_if_child_has_unsettled_fees(): void
    {
        $schoolYear = SchoolYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $feeStructure = FeeStructure::create([
            'school_year_id' => $schoolYear->id,
            'grade_level' => 'Grade 10',
            'name' => 'Tuition Fee',
            'amount' => 5000.00,
            'fee_type' => 'tuition',
            'is_active' => true,
        ]);

        // Student has an unsettled balance of ₱5,000
        StudentFee::create([
            'student_id' => $this->student->id,
            'fee_structure_id' => $feeStructure->id,
            'school_year_id' => $schoolYear->id,
            'total_amount' => 5000.00,
            'amount_paid' => 0.00,
            'balance' => 5000.00,
            'status' => 'unpaid',
        ]);

        $this->assertTrue($this->student->hasUnsettledFees());
        $this->assertEquals(5000.00, $this->student->getUnsettledFeesBalance());

        $reportCardType = DocumentType::create([
            'name' => 'Report Card (Form 138)',
            'description' => 'Certified true copy of report card',
            'fee_amount' => 100.00,
            'processing_days' => 3,
            'is_active' => true,
        ]);
        $this->assertTrue($reportCardType->isReportCard());

        // 1. Parent attempts to submit Report Card request -> blocked by financial clearance
        $futureDate = now()->addWeekdays(4)->format('Y-m-d');
        $response = $this->actingAs($this->parentUser)->post(route('parent.documents.store'), [
            'student_id' => $this->student->id,
            'document_type_id' => $reportCardType->id,
            'purpose' => 'College Application',
            'quantity' => 1,
            'appointment_date' => $futureDate,
            'appointment_time' => '9:30 AM - 10:00 AM',
        ]);

        $response->assertSessionHasErrors('document_type_id');
        $this->assertEquals(0, DocumentRequest::where('document_type_id', $reportCardType->id)->count());

        // 2. Parent visits the page -> sees financial hold notice & locked indicator
        $viewResponse = $this->actingAs($this->parentUser)->get(route('parent.documents.index', ['student_id' => $this->student->id]));
        $viewResponse->assertOk();
        $viewResponse->assertSee('Financial Hold on Report Card Requests');
        $viewResponse->assertSee('₱5,000.00');
        $viewResponse->assertSee('Unsettled Balance Lock');
    }

    public function test_parent_can_request_non_report_card_documents_even_with_unsettled_fees(): void
    {
        $schoolYear = SchoolYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $feeStructure = FeeStructure::create([
            'school_year_id' => $schoolYear->id,
            'grade_level' => 'Grade 10',
            'name' => 'Tuition Fee',
            'amount' => 3000.00,
            'fee_type' => 'tuition',
            'is_active' => true,
        ]);

        StudentFee::create([
            'student_id' => $this->student->id,
            'fee_structure_id' => $feeStructure->id,
            'school_year_id' => $schoolYear->id,
            'total_amount' => 3000.00,
            'amount_paid' => 0.00,
            'balance' => 3000.00,
            'status' => 'unpaid',
        ]);

        // Non-report-card document request (e.g. Good Moral) must succeed
        $goodMoralType = DocumentType::create([
            'name' => 'Certificate of Good Moral Character',
            'description' => 'Certificate of good conduct',
            'fee_amount' => 50.00,
            'processing_days' => 2,
            'is_active' => true,
        ]);
        $this->assertFalse($goodMoralType->isReportCard());

        $futureDate = now()->addWeekdays(4)->format('Y-m-d');
        $response = $this->actingAs($this->parentUser)->post(route('parent.documents.store'), [
            'student_id' => $this->student->id,
            'document_type_id' => $goodMoralType->id,
            'purpose' => 'Transfer requirement',
            'quantity' => 1,
            'appointment_date' => $futureDate,
            'appointment_time' => '9:30 AM - 10:00 AM',
        ]);

        $response->assertRedirect(route('parent.documents.index', ['student_id' => $this->student->id]));
        $this->assertEquals(1, DocumentRequest::where('document_type_id', $goodMoralType->id)->count());
    }

    public function test_parent_can_request_report_card_once_fees_are_fully_settled(): void
    {
        $schoolYear = SchoolYear::create([
            'name' => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date' => '2027-05-31',
            'is_current' => true,
        ]);

        $feeStructure = FeeStructure::create([
            'school_year_id' => $schoolYear->id,
            'grade_level' => 'Grade 10',
            'name' => 'Tuition Fee',
            'amount' => 4000.00,
            'fee_type' => 'tuition',
            'is_active' => true,
        ]);

        // Fully settled fee (balance = 0)
        StudentFee::create([
            'student_id' => $this->student->id,
            'fee_structure_id' => $feeStructure->id,
            'school_year_id' => $schoolYear->id,
            'total_amount' => 4000.00,
            'amount_paid' => 4000.00,
            'balance' => 0.00,
            'status' => 'paid',
        ]);

        $this->assertFalse($this->student->hasUnsettledFees());
        $this->assertEquals(0.00, $this->student->getUnsettledFeesBalance());

        $reportCardType = DocumentType::create([
            'name' => 'Report Card (SF9)',
            'description' => 'Official Progress Report Card',
            'fee_amount' => 100.00,
            'processing_days' => 3,
            'is_active' => true,
        ]);
        $this->assertTrue($reportCardType->isReportCard());

        $futureDate = now()->addWeekdays(4)->format('Y-m-d');
        $response = $this->actingAs($this->parentUser)->post(route('parent.documents.store'), [
            'student_id' => $this->student->id,
            'document_type_id' => $reportCardType->id,
            'purpose' => 'Transfer requirement',
            'quantity' => 1,
            'appointment_date' => $futureDate,
            'appointment_time' => '9:30 AM - 10:00 AM',
        ]);

        $response->assertRedirect(route('parent.documents.index', ['student_id' => $this->student->id]));
        $this->assertEquals(1, DocumentRequest::where('document_type_id', $reportCardType->id)->count());
    }
}
