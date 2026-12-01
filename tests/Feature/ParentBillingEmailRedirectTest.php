<?php

namespace Tests\Feature;

use App\Mail\GeneralNotificationMail;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentBillingEmailRedirectTest extends TestCase
{
    use RefreshDatabase;

    private SchoolYear $schoolYear;
    private User $parentUser;
    private ParentRecord $parentRecord;
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date'   => '2027-03-31',
            'is_current' => true,
        ]);

        $this->parentUser = User::create([
            'name'       => 'Maria Santos',
            'first_name' => 'Maria',
            'last_name'  => 'Santos',
            'email'      => 'maria.santos@parent.ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'parent',
            'is_active'  => true,
        ]);

        $this->parentRecord = ParentRecord::create([
            'user_id'    => $this->parentUser->id,
            'first_name' => 'Maria',
            'last_name'  => 'Santos',
            'email'      => 'maria.santos@parent.ccalipacity.edu.ph',
        ]);

        $this->student = Student::create([
            'first_name'        => 'Joshua',
            'last_name'         => 'Santos',
            'student_number'    => '2026-0042',
            'grade_level'       => 'Grade 3',
            'school_year_id'    => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);

        $this->parentRecord->students()->attach($this->student->id);
    }

    /**
     * Test that GeneralNotificationMail ensures absolute action URLs suitable for email clients.
     */
    public function test_general_notification_mail_ensures_absolute_action_urls(): void
    {
        // 1. Relative path should be automatically converted to absolute URL
        $mail = new GeneralNotificationMail(
            'Billing Notice',
            'Outstanding Tuition Balance',
            'Please settle tuition balance.',
            'Maria Santos',
            '/parent/payments?student_id=' . $this->student->id,
            'View Tuition & Billing in Portal'
        );

        $this->assertStringStartsWith('http', $mail->actionUrl);
        $this->assertStringContainsString('/parent/payments?student_id=' . $this->student->id, $mail->actionUrl);

        // 2. Rendered email view should contain the absolute action link with target="_blank"
        $rendered = $mail->render();
        $this->assertStringContainsString('href="' . $mail->actionUrl . '"', $rendered);
        $this->assertStringContainsString('target="_blank"', $rendered);
        $this->assertStringContainsString('View Tuition &amp; Billing in Portal', $rendered);
    }

    /**
     * Test that an unauthenticated guest accessing parent billing is redirected to the Parent Portal login.
     */
    public function test_unauthenticated_guest_accessing_parent_billing_redirects_to_parent_login(): void
    {
        $targetUrl = route('parent.payments.index', ['student_id' => $this->student->id]);

        $response = $this->get($targetUrl);

        // Should redirect to login with portal=parent parameter
        $response->assertRedirect(route('login', ['portal' => 'parent']));
    }

    /**
     * Test that after logging in, parent is redirected to their intended destination (billing), not profile.
     */
    public function test_parent_login_redirects_to_intended_billing_url(): void
    {
        $targetUrl = route('parent.payments.index', ['student_id' => $this->student->id]);

        // 1. Guest visits billing URL (capturing url.intended in session)
        $this->get($targetUrl);

        // 2. Parent logs in
        $response = $this->post('/login', [
            'login'    => $this->parentUser->email,
            'password' => 'Secret123!',
            'portal'   => 'parent',
            'terms'    => '1',
        ]);

        // 3. User should be redirected to the intended billing destination
        $response->assertRedirect($targetUrl);
    }

    /**
     * Test that both /parent/payments and /parent/billing endpoints directly load the billing view.
     */
    public function test_both_parent_payments_and_billing_routes_load_successfully(): void
    {
        $responsePayments = $this->actingAs($this->parentUser)->get('/parent/payments?student_id=' . $this->student->id);
        $responsePayments->assertStatus(200);
        $responsePayments->assertSee('Billing Overview');

        $responseBilling = $this->actingAs($this->parentUser)->get('/parent/billing?student_id=' . $this->student->id);
        $responseBilling->assertStatus(200);
        $responseBilling->assertSee('Billing Overview');
    }
}
