<?php

namespace Tests\Feature\Admin;

use App\Models\Classroom;
use App\Models\Discount;
use App\Models\Enrollment;
use App\Models\Feedback;
use App\Models\InstallmentPolicy;
use App\Models\ParentRecord;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use App\Services\Analytics\RoomExpansionService;
use Database\Seeders\EnrollmentHistoryAnalyticsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiPrescriptiveAdvisorTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected SchoolYear $activeSy;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $this->adminUser = User::create([
            'name'       => 'Analytics Admin',
            'email'      => 'gemini-admin@example.com',
            'password'   => bcrypt('password'),
            'role'       => 'admin',
            'admin_role' => 'super_admin',
            'is_active'  => true,
        ]);

        $this->seed(EnrollmentHistoryAnalyticsSeeder::class);

        foreach (RoomExpansionService::GRADES as $idx => $grade) {
            Classroom::create([
                'room_number' => 'Room 20' . ($idx + 1),
                'building'    => 'Main Academic Wing',
                'grade_level' => $grade,
                'capacity'    => 25,
                'status'      => 'active',
            ]);
        }

        $this->activeSy = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date'   => '2027-03-31',
            'is_current' => true,
        ]);
    }

    public function test_gemini_prescriptive_brief_enriches_cards_without_leaking_pii_and_caches(): void
    {
        config()->set('gemini.fake_in_tests', true);
        config()->set('gemini.api_key', 'fake-gemini-key');
        config()->set('analytics.prescriptive_ai.enabled', true);

        for ($i = 1; $i <= 5; $i++) {
            $stu = Student::create([
                'student_number'    => "STU-PII-99{$i}",
                'first_name'        => "SecretFirstName{$i}",
                'last_name'         => "SecretLastName{$i}",
                'grade_level'       => 'Kinder',
                'gender'            => 'female',
                'enrollment_status' => 'enrolled',
            ]);
            Enrollment::create([
                'student_id'        => $stu->id,
                'school_year_id'    => $this->activeSy->id,
                'grade_level'       => 'Kinder',
                'enrollment_status' => 'enrolled',
            ]);
        }

        $parent = ParentRecord::create([
            'first_name' => 'ConfidentialParent',
            'last_name'  => 'HiddenSurname',
            'email'      => 'private.parent@example.com',
            'phone'      => '09170009999',
        ]);
        Feedback::create([
            'parent_id' => $parent->id,
            'category'  => 'Facilities',
            'subject'   => 'Secret Feedback Subject',
            'message'   => 'UniqueRawFeedbackString_DoNotLeak',
            'rating'    => 3,
            'status'    => 'pending',
        ]);

        Discount::create([
            'name'                   => 'Early Enrollee Grant',
            'code'                   => 'EARLY10',
            'type'                   => 'percentage',
            'amount'                 => 10.00,
            'applicable_grade_level' => 'Kinder',
            'school_year_id'         => $this->activeSy->id,
            'is_active'              => true,
        ]);

        InstallmentPolicy::create([
            'name'                   => 'Standard 10-Month Installment - Kindergarten',
            'grade_level'            => 'Kindergarten',
            'school_year_id'         => $this->activeSy->id,
            'payment_scheme'         => 'installment',
            'downpayment_amount'     => 5000.00,
            'number_of_installments' => 10,
            'frequency'              => 'monthly',
            'is_active'              => true,
        ]);

        $mockJson = json_encode([
            'executive_brief' => 'Enrollment across K-6 shows strong retention (100%) alongside open seats in Kindergarten.',
            'confidence_note' => 'Feedback sample is currently n=1; expand parent surveys before treating scores as campus-wide.',
            'top_priorities'  => [
                'Fill 20 open Kinder seats via daycare and barangay caravans.',
                'Promote Early Enrollee Grant (10%) with Kindergarten 10-month installment option.',
            ],
            'grade_insights'  => [
                'Kinder' => [
                    'summary'      => '<script>alert(1)</script>Kinder utilization is 20% with 100% healthy retention; prioritize feeder recruitment.',
                    'action_items' => [
                        'Host a Saturday Kinder open house featuring Early Enrollee Grant (10%).',
                        'Present Standard 10-Month Installment - Kindergarten to incoming families.',
                    ],
                ],
            ],
        ]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [['text' => $mockJson]],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $resp = $this->actingAs($this->adminUser)
            ->postJson(route('admin.analytics.prescriptive.ai-brief'), [
                'school_year_id' => $this->activeSy->id,
            ]);

        $resp->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('ai_brief.source', 'gemini')
            ->assertJsonPath('ai_brief.status', 'warm');

        $kinderCard = collect($resp->json('low_enrollment'))->firstWhere('scope', 'Kinder');
        $this->assertNotNull($kinderCard);
        $this->assertTrue($kinderCard['ai_enhanced']);
        $this->assertStringNotContainsString('<script>', $kinderCard['body']);
        $this->assertStringContainsString('Kinder utilization is 20%', $kinderCard['body']);

        // Verify strictly zero PII in outgoing request to Gemini
        Http::assertSent(function ($request) {
            $body = $request->body();
            return !str_contains($body, 'SecretFirstName1')
                && !str_contains($body, 'ConfidentialParent')
                && !str_contains($body, 'private.parent@example.com')
                && !str_contains($body, 'STU-PII-991')
                && !str_contains($body, 'UniqueRawFeedbackString_DoNotLeak')
                && str_contains($body, 'Early Enrollee Grant');
        });

        // Second non-forced request hits cache without calling Gemini API again
        $respCached = $this->actingAs($this->adminUser)
            ->postJson(route('admin.analytics.prescriptive.ai-brief'), [
                'school_year_id' => $this->activeSy->id,
            ]);
        $respCached->assertOk()->assertJsonPath('ai_brief.cache_hit', true);
        Http::assertSentCount(1);
    }

    public function test_gemini_prescriptive_advisor_falls_back_gracefully_on_api_failure(): void
    {
        config()->set('gemini.fake_in_tests', true);
        config()->set('gemini.api_key', 'fake-gemini-key');
        config()->set('analytics.prescriptive_ai.enabled', true);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => 'rate_limited'], 429),
        ]);

        $resp = $this->actingAs($this->adminUser)
            ->postJson(route('admin.analytics.prescriptive.ai-brief'), [
                'school_year_id' => $this->activeSy->id,
            ]);

        $resp->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('ai_brief.source', 'fallback');
    }

    public function test_non_admin_cannot_generate_prescriptive_ai_brief(): void
    {
        $student = User::create([
            'name'      => 'Student User',
            'email'     => 'stu-ai@example.com',
            'password'  => bcrypt('password'),
            'role'      => 'student',
            'is_active' => true,
        ]);

        $this->actingAs($student)
            ->postJson(route('admin.analytics.prescriptive.ai-brief'))
            ->assertStatus(403);
    }
}

