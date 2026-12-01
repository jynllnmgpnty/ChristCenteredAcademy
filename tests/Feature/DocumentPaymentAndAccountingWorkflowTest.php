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
use App\Services\Finance\LedgerReconciliationService;
use App\Services\Finance\PaymentReversalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentPaymentAndAccountingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Super Admin',
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'email' => 'admin-docpay@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);
    }

    private function createParentWithStudent(string $suffix = '1'): array
    {
        $sy = SchoolYear::firstOrCreate(
            ['name' => '2026-2027'],
            [
                'start_date' => '2026-06-01',
                'end_date' => '2027-03-31',
                'is_current' => true,
            ]
        );

        $parentUser = User::create([
            'name' => "Parent {$suffix}",
            'first_name' => 'Parent',
            'last_name' => "User{$suffix}",
            'email' => "parent-docpay{$suffix}@test.com",
            'password' => bcrypt('password'),
            'role' => 'parent',
            'is_active' => true,
        ]);

        $parent = ParentRecord::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Parent',
            'last_name' => "User{$suffix}",
            'email' => "parent-docpay{$suffix}@test.com",
        ]);

        $student = Student::create([
            'student_number' => "STU-DOC-00{$suffix}",
            'first_name' => 'Mateo',
            'last_name' => "Reyes{$suffix}",
            'grade_level' => 'Grade 4',
            'school_year_id' => $sy->id,
            'enrollment_status' => 'enrolled',
        ]);

        $parent->students()->attach($student->id, ['relationship' => 'Mother']);

        return [$parentUser, $parent, $student, $sy];
    }

    public function test_parent_accounting_file_is_view_only_without_print_button(): void
    {
        [$parentUser, $parent, $student] = $this->createParentWithStudent('1');

        $response = $this->actingAs($parentUser)
            ->get(route('parent.children.accounting-file', $student));

        $response->assertStatus(200);
        $response->assertSee('View-Only Official Statement');
        $response->assertDontSee('Print Statement');
        $response->assertDontSee('window.print()');
        $response->assertSee('.parent-print-blocked-notice');
    }

    public function test_admin_accounting_files_directory_and_print_flag(): void
    {
        $admin = $this->createAdmin();
        [$parentUser, $parent, $student, $sy] = $this->createParentWithStudent('2');

        $dirResponse = $this->actingAs($admin)
            ->get(route('admin.billing.accounting-files', ['search' => $student->student_number]));

        $dirResponse->assertStatus(200);
        $dirResponse->assertSee('Pupil Accounting Files');
        $dirResponse->assertSee($student->student_number);
        $dirResponse->assertSee('print=1');

        $printResponse = $this->actingAs($admin)
            ->get(route('admin.students.accounting-file', ['student' => $student->id, 'school_year_id' => $sy->id, 'print' => 1]));

        $printResponse->assertStatus(200);
        $printResponse->assertSee('Accounting Files Directory');
        $printResponse->assertSee('Print / Export PDF');
        $printResponse->assertSee('window.print()');
    }

    public function test_analytics_pages_do_not_include_gender_distribution(): void
    {
        $admin = $this->createAdmin();

        $indexResp = $this->actingAs($admin)->get(route('admin.analytics.index'));
        $indexResp->assertStatus(200);
        $indexResp->assertDontSee('Gender Demographics');
        $indexResp->assertDontSee('Gender Distribution');
        $indexResp->assertDontSee('genderDonutChart');

        $popResp = $this->actingAs($admin)->get(route('admin.analytics.population'));
        $popResp->assertStatus(200);
        $popResp->assertDontSee('Gender Demographics');
        $popResp->assertDontSee('Gender Distribution');
        $popResp->assertDontSee('genderChart');
    }

    public function test_document_request_admin_sidebar_is_standalone_and_is_paid_checkbox_removed(): void
    {
        $admin = $this->createAdmin();
        [$parentUser, $parent, $student] = $this->createParentWithStudent('3');

        $docType = DocumentType::create([
            'name' => 'Certificate of Good Moral Character',
            'processing_days' => 2,
            'fee_amount' => 150.00,
            'is_active' => true,
        ]);

        $doc = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $docType->id,
            'purpose' => 'Scholarship',
            'quantity' => 1,
            'fee_amount' => 150.00,
            'status' => 'pending',
            'is_paid' => false,
        ]);

        $indexResp = $this->actingAs($admin)->get(route('admin.documents.index'));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('Documents');
        $indexResp->assertDontSee('name="is_paid"', false);
        $indexResp->assertDontSee('name="payment_method"', false);
        $indexResp->assertSee('Encode Payment');

        // Even if someone posts is_paid=1 directly to admin.documents.update, it must stay unpaid
        $updateResp = $this->actingAs($admin)->put(route('admin.documents.update', $doc), [
            'status' => 'processing',
            'payment_method' => 'gcash',
            'is_paid' => '1',
        ]);
        $updateResp->assertRedirect(route('admin.documents.index'));

        $doc->refresh();
        $this->assertFalse((bool) $doc->is_paid);
        $this->assertEquals('gcash', $doc->payment_method);
        $this->assertEquals('processing', $doc->status);
    }

    public function test_payment_channel_qr_assignment_parent_visibility_and_anti_idor(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        [$parentUser, $parent, $student] = $this->createParentWithStudent('4');
        [$otherParentUser] = $this->createParentWithStudent('5');

        $qrFile = UploadedFile::fake()->image('gcash-qr.png', 200, 200);

        $this->actingAs($admin)->put(route('admin.documents.payment-channels.update'), [
            'channels' => [
                'gcash' => [
                    'is_active' => '1',
                    'account_name' => 'CCA Finance Office',
                    'account_number' => '09171234567',
                    'instructions' => 'Send exact amount and save reference.',
                    'qr_image' => $qrFile,
                ],
                'bank_transfer' => [
                    'is_active' => '1',
                    'bank_name' => 'BDO',
                    'account_name' => 'Christ Centered Academy Inc.',
                    'account_number' => '0012-3456-7890',
                ],
                'cash' => [
                    'is_active' => '1',
                    'account_name' => 'School Cashier',
                ],
            ],
        ])->assertRedirect(route('admin.documents.index'));

        $gcashChannel = PaymentChannel::where('code', 'gcash')->first();
        $this->assertNotNull($gcashChannel->qr_image_path);
        Storage::disk('local')->assertExists($gcashChannel->qr_image_path);

        $docType = DocumentType::create([
            'name' => 'Certificate of Enrollment',
            'processing_days' => 1,
            'fee_amount' => 100.00,
            'is_active' => true,
        ]);

        $doc = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $docType->id,
            'purpose' => 'Visa Application',
            'quantity' => 1,
            'fee_amount' => 100.00,
            'payment_method' => 'gcash',
            'status' => 'pending',
            'is_paid' => false,
        ]);

        $parentResp = $this->actingAs($parentUser)->get(route('parent.documents.index', ['student_id' => $student->id]));
        $parentResp->assertStatus(200);
        $parentResp->assertSee('Visa Application');
        $parentResp->assertSee('₱ 100.00');
        $parentResp->assertDontSee('Pay via GCash');

        // Authenticated QR route works
        $this->actingAs($parentUser)
            ->get(route('payment-channels.qr', ['code' => 'gcash']))
            ->assertStatus(200);

        // Parent can submit digital payment reference for their own student
        $this->actingAs($parentUser)->post(route('parent.documents.payment-reference', $doc), [
            'parent_payment_reference' => 'GCASH-REF-889911',
        ])->assertRedirect(route('parent.documents.index', ['student_id' => $student->id]));

        $this->assertEquals('GCASH-REF-889911', $doc->fresh()->parent_payment_reference);

        // Another parent gets 403 (Anti-IDOR)
        $this->actingAs($otherParentUser)->post(route('parent.documents.payment-reference', $doc), [
            'parent_payment_reference' => 'FORGED-REF',
        ])->assertStatus(403);
    }

    public function test_cashier_other_payment_settlement_void_and_strict_print_gate(): void
    {
        $admin = $this->createAdmin();
        [$parentUser, $parent, $student, $sy] = $this->createParentWithStudent('6');

        // Give student a Tuition fee so we verify Other Payment does NOT deduct Tuition balance
        $tuitionStructure = FeeStructure::create([
            'school_year_id' => $sy->id,
            'grade_level' => 'Grade 4',
            'name' => 'Grade 4 Tuition Fee',
            'fee_type' => 'tuition',
            'amount' => 10000.00,
            'is_active' => true,
        ]);

        $studentFee = StudentFee::create([
            'student_id' => $student->id,
            'fee_structure_id' => $tuitionStructure->id,
            'school_year_id' => $sy->id,
            'total_amount' => 10000.00,
            'amount_paid' => 0.00,
            'balance' => 10000.00,
            'status' => 'unpaid',
        ]);

        $docType = DocumentType::create([
            'name' => 'Certificate of Good Moral Character',
            'processing_days' => 2,
            'fee_amount' => 250.00,
            'is_active' => true,
        ]);

        $doc = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $docType->id,
            'purpose' => 'Scholarship Requirement',
            'quantity' => 1,
            'fee_amount' => 250.00,
            'payment_method' => 'gcash',
            'status' => 'processing',
            'is_paid' => false,
        ]);

        // 1. Strictly blocked from printing while unpaid (even if status = processing)
        $this->assertFalse($doc->isPrintable());
        $this->actingAs($admin)
            ->get(route('admin.reports.documents.print', $doc))
            ->assertRedirect(route('admin.documents.index'));

        // 2. Cashier encodes Document Request as Other Payment
        $payResp = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'gcash',
            'or_number' => 'OR-DOC-9001',
            'reference_number' => 'GCASH-123456',
            'document_request_ids' => [$doc->id],
        ]);
        $payResp->assertRedirect(route('admin.payments.index'));

        $doc->refresh();
        $studentFee->refresh();

        $this->assertTrue((bool) $doc->is_paid);
        $this->assertNotNull($doc->payment_id);
        $this->assertEquals('OR-DOC-9001', $doc->payment->or_number);
        $this->assertEquals(Payment::CATEGORY_OTHER_PAYMENT, $doc->payment->payment_category);

        // Tuition fee balance remains untouched (10000.00)
        $this->assertEquals(10000.00, (float) $studentFee->balance);
        $this->assertEquals(0.00, (float) $studentFee->amount_paid);

        // Pupil Accounting File lists it in OTHERS column without subtracting Tuition running balance
        $ledger = app(LedgerReconciliationService::class)->getPupilAccountingFile($student, $sy->id);
        $this->assertEquals(10000.00, (float) $ledger['current_balance']);
        $this->assertCount(1, $ledger['ledger_rows']);
        $this->assertEquals(250.00, (float) $ledger['ledger_rows'][0]['others_raw']);

        // 3. Now paid + processing => Printable!
        $this->assertTrue($doc->isPrintable());
        $printResp = $this->actingAs($admin)->get(route('admin.reports.documents.print', $doc));
        $printResp->assertStatus(200);
        $printResp->assertSee('Christ Centered Academy of Lipa City Inc.');
        $printResp->assertSee('CERTIFICATE OF GOOD MORAL');
        $printResp->assertSee('MA. VENUS P. ALEJANDRO');
        $printResp->assertSee('School Head');
        $printResp->assertSee('Note: Not valid without seal.');
        $printResp->assertSee('OR #OR-DOC-9001');

        // 4. Voiding payment reverts DocumentRequest back to unpaid & unprintable
        app(PaymentReversalService::class)->voidPayment($doc->payment, $admin, 'Cancelled duplicate');
        $doc->refresh();
        $this->assertFalse((bool) $doc->is_paid);
        $this->assertNull($doc->payment_id);
        $this->assertFalse($doc->isPrintable());
    }

    public function test_admin_can_update_document_type_fee_and_new_requests_inherit_updated_fee(): void
    {
        $admin = $this->createAdmin();
        [$parentUser, $parent, $student] = $this->createParentWithStudent('4');

        $docType = DocumentType::create([
            'name' => 'Form 137 (SF10)',
            'processing_days' => 5,
            'daily_capacity' => 5,
            'workload_adjustment_enabled' => true,
            'fee_amount' => 150.00,
            'is_active' => true,
        ]);

        // Existing request placed BEFORE fee update keeps its quoted snapshot
        $existingRequest = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $docType->id,
            'purpose' => 'Prior Transfer',
            'quantity' => 1,
            'fee_amount' => 150.00,
            'status' => 'pending',
        ]);

        // Index UI exposes editable fee_amount field (not hidden)
        $indexResp = $this->actingAs($admin)->get(route('admin.documents.index'));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('Fees &amp; Capacity Settings', false);
        $indexResp->assertSee('name="fee_amount"', false);

        // Admin updates catalog default fee from 150.00 to 275.00
        $updateResp = $this->actingAs($admin)->put(route('admin.documents.types.update', $docType), [
            'fee_amount' => '275.00',
            'processing_days' => 5,
            'daily_capacity' => 8,
            'workload_adjustment_enabled' => '1',
        ]);
        $updateResp->assertRedirect(route('admin.documents.index'));
        $updateResp->assertSessionHas('success');

        $docType->refresh();
        $this->assertEquals(275.00, (float) $docType->fee_amount);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'DOCUMENT_TYPE_UPDATED',
        ]);

        // Existing request preserves original ₱150.00 quote
        $this->assertEquals(150.00, (float) $existingRequest->fresh()->fee_amount);

        // New parent request inherits ₱275.00 * quantity (2 = ₱550.00)
        $storeResp = $this->actingAs($parentUser)->post(route('parent.documents.store'), [
            'student_id' => $student->id,
            'document_type_id' => $docType->id,
            'purpose' => 'Scholarship Filing',
            'quantity' => 2,
            'appointment_date' => now()->addWeekdays(6)->toDateString(),
        ]);
        $storeResp->assertRedirect();

        $newRequest = DocumentRequest::where('id', '!=', $existingRequest->id)->latest('id')->firstOrFail();
        $this->assertEquals(550.00, (float) $newRequest->fee_amount);
    }

    public function test_paid_document_request_blocks_fee_amount_modification(): void
    {
        $admin = $this->createAdmin();
        [$parentUser, $parent, $student] = $this->createParentWithStudent('5');

        $docType = DocumentType::create([
            'name' => 'Certificate of Enrollment',
            'processing_days' => 2,
            'fee_amount' => 100.00,
            'is_active' => true,
        ]);

        $paidDoc = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $docType->id,
            'purpose' => 'Bank Requirement',
            'quantity' => 1,
            'fee_amount' => 100.00,
            'payment_method' => 'cash',
            'status' => 'processing',
            'is_paid' => true,
        ]);

        // Edit view displays read-only lock notice for settled fee
        $this->actingAs($admin)
            ->get(route('admin.documents.edit', $paidDoc))
            ->assertStatus(200)
            ->assertSee('Locked: Already settled via Official Receipt');

        // Attempting to change fee_amount via PUT is rejected
        $updateResp = $this->actingAs($admin)
            ->from(route('admin.documents.edit', $paidDoc))
            ->put(route('admin.documents.update', $paidDoc), [
                'student_id' => $student->id,
                'document_type_id' => $docType->id,
                'purpose' => 'Bank Requirement',
                'quantity' => 1,
                'status' => 'processing',
                'payment_method' => 'cash',
                'fee_amount' => '350.00',
            ]);

        $updateResp->assertRedirect(route('admin.documents.edit', $paidDoc));
        $updateResp->assertSessionHasErrors('fee_amount');
        $this->assertEquals(100.00, (float) $paidDoc->fresh()->fee_amount);
    }

    public function test_admin_can_add_document_type_and_it_syncs_across_portals_and_analytics(): void
    {
        $admin = $this->createAdmin();
        [$parentUser, $parent, $student] = $this->createParentWithStudent('6');

        $storeResp = $this->actingAs($admin)->post(route('admin.documents.types.store'), [
            'name' => 'Certificate of Honorable Dismissal',
            'description' => 'Official transfer credential for moving to another school.',
            'fee_amount' => '180.00',
            'processing_days' => 4,
            'daily_capacity' => 6,
            'workload_adjustment_enabled' => '1',
        ]);

        $storeResp->assertRedirect(route('admin.documents.index'));
        $storeResp->assertSessionHas('success');

        $docType = DocumentType::where('name', 'Certificate of Honorable Dismissal')->firstOrFail();
        $this->assertEquals(180.00, (float) $docType->fee_amount);
        $this->assertEquals(4, (int) $docType->processing_days);
        $this->assertEquals(6, (int) $docType->daily_capacity);
        $this->assertTrue((bool) $docType->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'DOCUMENT_TYPE_CREATED',
        ]);

        // 1. Synced to Admin Document Requests modal & filter
        $this->actingAs($admin)
            ->get(route('admin.documents.index'))
            ->assertStatus(200)
            ->assertSee('Certificate of Honorable Dismissal')
            ->assertSee('Add New Document Type');

        // 2. Synced to Parent Portal Document Request catalog
        $this->actingAs($parentUser)
            ->get(route('parent.documents.index', ['student_id' => $student->id]))
            ->assertStatus(200)
            ->assertSee('Certificate of Honorable Dismissal')
            ->assertSee('Official transfer credential for moving to another school.');

        // 3. Synced to Student Portal Document Request catalog
        $studentUser = User::create([
            'name' => 'Mateo Reyes6',
            'first_name' => 'Mateo',
            'last_name' => 'Reyes6',
            'email' => 'student-docpay6@test.com',
            'password' => bcrypt('password'),
            'role' => 'student',
            'is_active' => true,
        ]);
        $student->update(['user_id' => $studentUser->id]);
        $this->actingAs($studentUser)
            ->get(route('student.documents.index'))
            ->assertStatus(200)
            ->assertSee('Certificate of Honorable Dismissal')
            ->assertSee('180.00');

        // 4. Synced to Admin Document Analytics
        $this->actingAs($admin)
            ->get(route('admin.analytics.document-requests'))
            ->assertStatus(200)
            ->assertSee('Certificate of Honorable Dismissal');
    }

    public function test_admin_can_delete_unused_document_type_and_safely_archive_in_use_document_type(): void
    {
        $admin = $this->createAdmin();
        [$parentUser, $parent, $student] = $this->createParentWithStudent('7');

        $unusedType = DocumentType::create([
            'name' => 'Temporary Special Certification',
            'description' => 'Unused test document',
            'fee_amount' => 75.00,
            'processing_days' => 2,
            'daily_capacity' => 5,
            'workload_adjustment_enabled' => true,
            'is_active' => true,
        ]);

        $inUseType = DocumentType::create([
            'name' => 'Legacy Diploma Certified Copy',
            'description' => 'Has historical request',
            'fee_amount' => 200.00,
            'processing_days' => 5,
            'daily_capacity' => 3,
            'workload_adjustment_enabled' => true,
            'is_active' => true,
        ]);

        $historicalRequest = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $inUseType->id,
            'purpose' => 'Alumni Verification',
            'quantity' => 1,
            'fee_amount' => 200.00,
            'status' => 'released',
            'is_paid' => true,
        ]);

        // Case A: Deleting an unused document type permanently removes it
        $delUnusedResp = $this->actingAs($admin)->delete(route('admin.documents.types.destroy', $unusedType));
        $delUnusedResp->assertRedirect(route('admin.documents.index'));
        $this->assertDatabaseMissing('document_types', ['id' => $unusedType->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'DOCUMENT_TYPE_DELETED']);

        // Case B: Deleting an in-use document type safely archives it (is_active = false) instead of cascade-deleting historical requests
        $delInUseResp = $this->actingAs($admin)->delete(route('admin.documents.types.destroy', $inUseType));
        $delInUseResp->assertRedirect(route('admin.documents.index'));

        $inUseType->refresh();
        $this->assertFalse((bool) $inUseType->is_active);
        $this->assertDatabaseHas('document_requests', ['id' => $historicalRequest->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'DOCUMENT_TYPE_ARCHIVED']);

        // Parent Portal no longer lists the archived type in the active dropdown
        $parentPage = $this->actingAs($parentUser)
            ->get(route('parent.documents.index', ['student_id' => $student->id]));
        $parentPage->assertStatus(200);
        $parentPage->assertDontSee('data-name="Legacy Diploma Certified Copy"', false);

        // Submitting a new request for an archived document_type_id is blocked by validation
        $blockedPost = $this->actingAs($parentUser)
            ->from(route('parent.documents.index', ['student_id' => $student->id]))
            ->post(route('parent.documents.store'), [
                'student_id' => $student->id,
                'document_type_id' => $inUseType->id,
                'purpose' => 'Attempted request on archived type',
                'quantity' => 1,
                'appointment_date' => now()->addWeekdays(6)->toDateString(),
            ]);
        $blockedPost->assertRedirect(route('parent.documents.index', ['student_id' => $student->id]));
        $blockedPost->assertSessionHasErrors('document_type_id');
    }

    public function test_admin_documents_removes_payment_channels_and_qr_modal_and_preserves_encode_payment_cashier_flow(): void
    {
        $admin = $this->createAdmin();
        [$parentUser, $parent, $student] = $this->createParentWithStudent('encode_flow');

        $docType = DocumentType::create([
            'name' => 'Certified True Copy Transcript',
            'fee_amount' => 180.00,
            'processing_days' => 3,
            'daily_capacity' => 10,
            'workload_adjustment_enabled' => true,
            'is_active' => true,
        ]);

        $docRequest = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $docType->id,
            'purpose' => 'Employment Application',
            'quantity' => 2,
            'fee_amount' => 360.00,
            'status' => 'pending',
            'is_paid' => false,
        ]);

        // 1. Verify Admin index view has NO "Payment Channels & QR" button and NO #paymentChannelsModal
        $indexResp = $this->actingAs($admin)->get(route('admin.documents.index'));
        $indexResp->assertStatus(200);
        $indexResp->assertDontSee('Payment Channels &amp; QR', false);
        $indexResp->assertDontSee('id="paymentChannelsModal"', false);

        // 2. Verify "Encode Payment" link is present for this unpaid request
        $indexResp->assertSee(route('admin.payments.create', [
            'student_id' => $student->id,
            'document_request_id' => $docRequest->id,
        ]));
        $indexResp->assertSee('Encode Payment');

        // 3. Verify Admin show view has NO payment_method dropdown and shows Encode Payment link
        $showResp = $this->actingAs($admin)->get(route('admin.documents.show', $docRequest));
        $showResp->assertStatus(200);
        $showResp->assertDontSee('Designated Parent Payment Method');
        $showResp->assertDontSee('name="payment_method"', false);
        $showResp->assertSee('Cashier Payment &amp; Settlement', false);
        $showResp->assertSee(route('admin.payments.create', [
            'student_id' => $student->id,
            'document_request_id' => $docRequest->id,
        ]));

        // 4. Encode Payment via Cashier Other Payments
        $paymentPost = $this->actingAs($admin)->post(route('admin.payments.store'), [
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'document_request_ids' => [$docRequest->id],
            'amount' => 360.00,
            'description' => 'Settlement for CTC Transcript',
        ]);
        $paymentPost->assertRedirect(route('admin.payments.index'));

        // 5. Verify the document request is now marked as paid with payment_id
        $docRequest->refresh();
        $this->assertTrue((bool) $docRequest->is_paid);
        $this->assertNotNull($docRequest->payment_id);

        $payment = Payment::find($docRequest->payment_id);
        $this->assertNotNull($payment);
        $this->assertEquals(360.00, (float) $payment->amount);

        // 6. Verify Admin index now displays Paid with OR number and no longer shows Encode Payment for this request
        $indexAfterPay = $this->actingAs($admin)->get(route('admin.documents.index'));
        $indexAfterPay->assertStatus(200);
        $indexAfterPay->assertSee('OR #' . $payment->or_number);
        $indexAfterPay->assertDontSee(route('admin.payments.create', [
            'student_id' => $student->id,
            'document_request_id' => $docRequest->id,
        ]));
    }

    public function test_certificate_of_enrollment_renders_official_template_design(): void
    {
        $admin = $this->createAdmin();
        [$parentUser, $parent, $student] = $this->createParentWithStudent('enroll_cert');

        $docType = DocumentType::create([
            'name' => 'Certificate of Enrollment',
            'fee_amount' => 150.00,
            'processing_days' => 2,
            'daily_capacity' => 10,
            'workload_adjustment_enabled' => true,
            'is_active' => true,
        ]);

        $docRequest = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $docType->id,
            'purpose' => 'Passport and Visa Renewal',
            'quantity' => 1,
            'fee_amount' => 150.00,
            'status' => 'ready',
            'is_paid' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.documents.print', $docRequest));
        $response->assertStatus(200);

        // Header
        $response->assertSee('Christ Centered Academy of Lipa City Inc.');
        $response->assertSee('Purok 1, Inosluban, Lipa City, Batangas');
        $response->assertSee('(043) 404-9927');
        $response->assertSee('“And Jesus grew in wisdom and stature, and in favor with God and men.”', false);

        // Title & Salutation
        $response->assertSee('CERTIFICATE OF ENROLLMENT');
        $response->assertSee('To Whom It May Concern:');

        // Body Text
        $response->assertSee('This is to certify that');
        $response->assertSee('is currently enrolled as Grade');
        $response->assertSee('pupil in this school for School Year');
        $response->assertSee('This certification is issued upon the request of his/her');
        $response->assertSee('for all legal intents and purposes which serve his/her best.');
        $response->assertSee('at CCALCI, Purok 1, Brgy. Inosluban, Lipa City.');

        // Signatories
        $response->assertSee('Signed by:');
        $response->assertSee('MA. CRIZEL V. TONDO');
        $response->assertSee('School Registrar');
        $response->assertSee('Noted by:');
        $response->assertSee('MA. VENUS P. ALEJANDRO');
        $response->assertSee('School Head');
        $response->assertSee('Note: Not valid without seal.');

        // Centered Blank Underline CSS Rules
        $response->assertSee('text-align: center !important;', false);
        $response->assertSee('text-indent: 0 !important;', false);
        $response->assertSee('cert-fill cert-fill-name', false);
        $response->assertSee('cert-fill cert-fill-grade', false);
        $response->assertSee('cert-fill cert-fill-sy', false);
    }

    public function test_certificate_of_good_moral_renders_official_template_design_with_centered_blanks(): void
    {
        $admin = $this->createAdmin();
        [$parentUser, $parent, $student] = $this->createParentWithStudent('good_moral');

        $docType = DocumentType::create([
            'name' => 'Certificate of Good Moral Character',
            'fee_amount' => 150.00,
            'processing_days' => 2,
            'daily_capacity' => 10,
            'workload_adjustment_enabled' => true,
            'is_active' => true,
        ]);

        $docRequest = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $docType->id,
            'purpose' => 'Employment & Part-time Work Verification',
            'quantity' => 1,
            'fee_amount' => 150.00,
            'status' => 'released',
            'is_paid' => true,
            'released_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.documents.print', $docRequest));
        $response->assertStatus(200);

        // Header & Logo
        $response->assertSee('Christ Centered Academy of Lipa City Inc.');
        $response->assertSee('Purok 1, Inosluban, Lipa City, Batangas');
        $response->assertSee('(043) 404-9927');
        $response->assertSee('“And Jesus grew in wisdom and stature, and in favor with God and men.”', false);

        // Document Title
        $response->assertSee('CERTIFICATE OF GOOD MORAL');
        $response->assertSee('TO WHOM IT MAY CONCERN:');

        // Body Text
        $response->assertSee('THIS IS TO CERTIFY that');
        $response->assertSee('was officially enrolled as Grade');
        $response->assertSee('during the school year');
        $response->assertSee('This is to certify further that the aforementioned student has no derogatory record');
        $response->assertSee('Given this');
        $response->assertSee('at Christ Centered Academy of Lipa City Inc.');

        // Centered Blank Underline CSS Rules and Flush Paragraph
        $response->assertSee('text-align: center !important;', false);
        $response->assertSee('text-indent: 0 !important;', false);
        $response->assertSee('cert-good-moral-para-flush', false);
        $response->assertSee('cert-fill cert-fill-name', false);
        $response->assertSee('cert-fill cert-fill-grade', false);
        $response->assertSee('cert-fill cert-fill-sy', false);
        $response->assertSee('cert-fill cert-fill-date', false);

        // Signatory
        $response->assertSee('MA. VENUS P. ALEJANDRO, MCE DEL (h.c.)');
        $response->assertSee('School Head');
        $response->assertSee('Note: Not valid without seal.');
    }

    public function test_sf10_permanent_record_renders_official_deped_format_with_two_sheets_and_boxes(): void
    {
        $admin = $this->createAdmin();
        [$parentUser, $parent, $student] = $this->createParentWithStudent('sf10_student');

        $student->update([
            'lrn' => '109876543210',
            'grade_level' => 'Grade 3',
            'date_of_birth' => '2017-08-15',
            'gender' => 'male',
        ]);

        $docType = DocumentType::create([
            'name' => 'Permanent Record (SF10 / Form 137)',
            'fee_amount' => 200.00,
            'processing_days' => 3,
            'daily_capacity' => 5,
            'workload_adjustment_enabled' => true,
            'is_active' => true,
        ]);

        $docRequest = DocumentRequest::create([
            'student_id' => $student->id,
            'document_type_id' => $docType->id,
            'purpose' => 'Transfer to Another School / Regional Accreditation',
            'quantity' => 1,
            'fee_amount' => 200.00,
            'status' => 'ready',
            'is_paid' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.documents.print', $docRequest));
        $response->assertStatus(200);

        // Header (DepEd Standard)
        $response->assertSee('SF10-ES');
        $response->assertSee('Republic of the Philippines');
        $response->assertSee('Department of Education');
        $response->assertSee('Learner Permanent Record for Elementary School (SF10-ES)');
        $response->assertSee('(Formerly Form 137)');
        $response->assertSee('DEPARTMENT');
        $response->assertSee('OF EDUCATION');

        // Section 1: Learner Personal Information
        $response->assertSee("LEARNER'S PERSONAL INFORMATION", false);
        $response->assertSee('LAST NAME:');
        $response->assertSee('FIRST NAME:');
        $response->assertSee('Learner Reference Number (LRN):');
        $response->assertSee('109876543210');
        $response->assertSee('08/15/2017');
        $response->assertSee('Male');

        // Section 2: Eligibility for Elementary School Enrolment
        $response->assertSee('ELIGIBILITY FOR ELEMENTARY SCHOOL ENROLMENT');
        $response->assertSee('Kinder Progress Report');
        $response->assertSee('ECCD Checklist');
        $response->assertSee('Kindergarten Certificate of Completion');
        $response->assertSee('Christ Centered Academy of Lipa City Inc.');
        $response->assertSee('427030');
        $response->assertSee('Purok 1, Inosluban, Lipa City, Batangas');

        // Section 3: Scholastic Record (Page 1)
        $response->assertSee('SCHOLASTIC RECORD');
        $response->assertSee('LEARNING AREAS');
        $response->assertSee('Quarterly Rating');
        $response->assertSee('Final Rating');
        $response->assertSee('General Average');
        $response->assertSee('Remedial Classes');
        $response->assertSee('SFRT 2017');

        // Page 2: Sheet 2 & Certification
        $response->assertSee('Page 2 of 2');
        $response->assertSee('For Transfer Out /Elementary School Completer Only');
        $response->assertSee('CERTIFICATION');
        $response->assertSee('I CERTIFY that this is a true record of');
        $response->assertSee('and that he/she is eligible for admission to Grade');
        $response->assertSee('MA. VENUS P. ALEJANDRO, MCE DEL (h.c.)');
        $response->assertSee('(Affix School Seal here)');
        $response->assertSee('SFRT Revised 2017');

        // Print & Jump Elements
        $response->assertSee('Page 1 (Grades 1–4)', false);
        $response->assertSee('Page 2 (Grades 5–6 &amp; Certification)', false);
        $response->assertSee('sf10-page-1', false);
        $response->assertSee('sf10-page-2', false);
    }
}
