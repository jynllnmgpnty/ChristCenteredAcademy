<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Student;
use App\Models\ParentRecord;
use App\Models\DocumentType;
use App\Models\DocumentRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ParentDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_can_view_document_request_page_with_appointment_date_picker(): void
    {
        $parentUser = User::create([
            'name' => 'Maria Santos',
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria@test.com',
            'password' => bcrypt('password'),
            'role' => 'parent',
            'is_active' => true,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria@test.com',
        ]);

        $student = Student::create([
            'student_number' => 'STU-2026-001',
            'first_name' => 'Carlo',
            'last_name' => 'Santos',
            'grade_level' => 'Grade 3',
            'enrollment_status' => 'enrolled',
        ]);

        $parentRecord->students()->attach($student->id, ['relationship' => 'Mother']);

        $docType = DocumentType::create([
            'name' => 'Certificate of Good Moral Character',
            'description' => 'Official certificate of conduct',
            'processing_days' => 2,
            'fee_amount' => 100.00,
            'is_active' => true,
        ]);

        $response = $this->actingAs($parentUser)->get(route('parent.documents.index'));

        $response->assertStatus(200);
        $response->assertSee('Schedule Physical Claim Appointment');
        $response->assertSee('cal-prev-btn');
        $response->assertSee('cal-next-btn');
        $response->assertSee('calendar-days-grid');
        $response->assertSee('selected-appointment-badge');
        $response->assertSee('appointment_date');
        $response->assertSee('appointment_time');
    }

    public function test_parent_can_submit_document_request_with_scheduled_appointment(): void
    {
        $parentUser = User::create([
            'name' => 'Maria Santos',
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria@test.com',
            'password' => bcrypt('password'),
            'role' => 'parent',
            'is_active' => true,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria@test.com',
        ]);

        $student = Student::create([
            'student_number' => 'STU-2026-001',
            'first_name' => 'Carlo',
            'last_name' => 'Santos',
            'grade_level' => 'Grade 3',
            'enrollment_status' => 'enrolled',
        ]);

        $parentRecord->students()->attach($student->id, ['relationship' => 'Mother']);

        $docType = DocumentType::create([
            'name' => 'Certificate of Good Moral Character',
            'description' => 'Official certificate of conduct',
            'processing_days' => 2,
            'fee_amount' => 100.00,
            'is_active' => true,
        ]);

        $target = app(\App\Services\DocumentWorkingDayService::class)->addWorkingDays(now(), (int) $docType->processing_days + 1);
        $appointmentDate = $target->format('Y-m-d');
        $appointmentTime = '10:00 AM - 10:30 AM';

        $response = $this->actingAs($parentUser)->post(route('parent.documents.store'), [
            'student_id' => $student->id,
            'document_type_id' => $docType->id,
            'purpose' => 'Scholarship Application',
            'quantity' => 1,
            'appointment_date' => $appointmentDate,
            'appointment_time' => $appointmentTime,
        ]);

        $response->assertRedirect(route('parent.documents.index', ['student_id' => $student->id]));

        $docRequest = DocumentRequest::where('student_id', $student->id)->first();
        $this->assertNotNull($docRequest);
        $this->assertEquals('Scholarship Application', $docRequest->purpose);
        $this->assertEquals($appointmentDate, $docRequest->appointment_date->format('Y-m-d'));
        $this->assertEquals($appointmentTime, $docRequest->appointment_time);
        $this->assertStringContainsString('Physical Claim Appointment', $docRequest->remarks);

        // Follow redirect to verify claim appointment is displayed in request history
        $indexResponse = $this->actingAs($parentUser)->get(route('parent.documents.index', ['student_id' => $student->id]));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Scholarship Application');
        $indexResponse->assertSee($appointmentTime);
    }

    public function test_parent_cannot_book_appointment_on_holiday_or_no_class_day(): void
    {
        $parentUser = User::create([
            'name' => 'Maria Santos',
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria@test.com',
            'password' => bcrypt('password'),
            'role' => 'parent',
            'is_active' => true,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria@test.com',
        ]);

        $student = Student::create([
            'student_number' => 'STU-2026-001',
            'first_name' => 'Carlo',
            'last_name' => 'Santos',
            'grade_level' => 'Grade 3',
            'enrollment_status' => 'enrolled',
        ]);

        $parentRecord->students()->attach($student->id, ['relationship' => 'Mother']);

        $docType = DocumentType::create([
            'name' => 'Certificate of Enrollment',
            'description' => 'Proof of enrollment',
            'processing_days' => 1,
            'fee_amount' => 50.00,
            'is_active' => true,
        ]);

        // Create a holiday event in CalendarEvent
        $holidayDate = now()->next(\Carbon\Carbon::FRIDAY)->format('Y-m-d');
        \App\Models\CalendarEvent::create([
            'title' => 'National Heroes Day',
            'description' => 'Regular Holiday / No Classes',
            'start_date' => $holidayDate,
            'end_date' => $holidayDate,
            'type' => 'holiday',
            'is_no_class' => true,
            'school_days_count' => 0,
        ]);

        $response = $this->actingAs($parentUser)->post(route('parent.documents.store'), [
            'student_id' => $student->id,
            'document_type_id' => $docType->id,
            'purpose' => 'Transfer Requirement',
            'quantity' => 1,
            'appointment_date' => $holidayDate,
            'appointment_time' => '8:30 AM - 9:00 AM',
        ]);

        $response->assertSessionHasErrors(['appointment_date']);
        $this->assertDatabaseMissing('document_requests', [
            'student_id' => $student->id,
            'appointment_date' => $holidayDate,
        ]);
    }

    public function test_parent_cannot_book_appointment_on_sunday(): void
    {
        $parentUser = User::create([
            'name' => 'Maria Santos',
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria@test.com',
            'password' => bcrypt('password'),
            'role' => 'parent',
            'is_active' => true,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria@test.com',
        ]);

        $student = Student::create([
            'student_number' => 'STU-2026-001',
            'first_name' => 'Carlo',
            'last_name' => 'Santos',
            'grade_level' => 'Grade 3',
            'enrollment_status' => 'enrolled',
        ]);

        $parentRecord->students()->attach($student->id, ['relationship' => 'Mother']);

        $docType = DocumentType::create([
            'name' => 'Certificate of Enrollment',
            'description' => 'Proof of enrollment',
            'processing_days' => 1,
            'fee_amount' => 50.00,
            'is_active' => true,
        ]);

        $sundayDate = now()->next(\Carbon\Carbon::SUNDAY)->format('Y-m-d');

        $response = $this->actingAs($parentUser)->post(route('parent.documents.store'), [
            'student_id' => $student->id,
            'document_type_id' => $docType->id,
            'purpose' => 'Transfer Requirement',
            'quantity' => 1,
            'appointment_date' => $sundayDate,
            'appointment_time' => '8:30 AM - 9:00 AM',
        ]);

        $response->assertSessionHasErrors(['appointment_date']);
        $this->assertDatabaseMissing('document_requests', [
            'student_id' => $student->id,
            'appointment_date' => $sundayDate,
        ]);
    }
}
