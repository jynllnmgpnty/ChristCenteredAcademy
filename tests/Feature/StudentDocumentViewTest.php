<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Student;
use App\Models\DocumentType;
use App\Models\DocumentRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;

class StudentDocumentViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_view_document_requests_page_in_view_only_mode(): void
    {
        $user = User::create([
            'name' => 'Juan Dela Cruz',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'email' => 'student@test.com',
            'password' => bcrypt('password'),
            'role' => 'student',
            'is_active' => true,
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'student_number' => 'STU-1001',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'grade_level' => 'Grade 4',
            'enrollment_status' => 'enrolled',
        ]);

        $docType = DocumentType::create([
            'name' => 'Certificate of Good Moral Character',
            'description' => 'Official certificate of conduct',
            'processing_days' => 3,
            'fee_amount' => 150.00,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('student.documents.index'));

        $response->assertStatus(200);
        $response->assertSee('Document Requests');
        $response->assertSee('Official Document Request Policy');
        $response->assertSee('Certificate of Good Moral Character');
        $response->assertDontSee('Submit Request');
        $response->assertDontSee('Schedule Physical Claim Appointment');
    }

    public function test_student_cannot_submit_document_requests(): void
    {
        $user = User::create([
            'name' => 'Juan Dela Cruz',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'email' => 'student@test.com',
            'password' => bcrypt('password'),
            'role' => 'student',
            'is_active' => true,
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'student_number' => 'STU-1001',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'grade_level' => 'Grade 4',
            'enrollment_status' => 'enrolled',
        ]);

        $docType = DocumentType::create([
            'name' => 'Certificate of Good Moral Character',
            'description' => 'Official certificate of conduct',
            'processing_days' => 3,
            'fee_amount' => 150.00,
            'is_active' => true,
        ]);

        // Post request should either be 404/405 (route does not exist) or redirect away
        $response = $this->actingAs($user)->post('/student/documents', [
            'document_type_id' => $docType->id,
            'purpose' => 'Test request',
            'quantity' => 1,
        ]);

        $this->assertTrue(in_array($response->getStatusCode(), [302, 404, 405]));
    }
}
