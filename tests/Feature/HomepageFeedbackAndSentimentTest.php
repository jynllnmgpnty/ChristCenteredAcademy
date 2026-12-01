<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\ParentRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class HomepageFeedbackAndSentimentTest extends TestCase
{
    use RefreshDatabase;

    private User $parentUser;
    private ParentRecord $parentRecord;
    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parentUser = User::factory()->create([
            'role' => 'parent',
            'name' => 'Maria Clara Dela Cruz',
            'email' => 'mariaclara@example.com',
        ]);

        $this->parentRecord = ParentRecord::create([
            'user_id' => $this->parentUser->id,
            'first_name' => 'Maria Clara',
            'last_name' => 'Dela Cruz',
            'phone' => '09171234567',
        ]);

        $this->adminUser = User::factory()->create([
            'role' => 'admin',
            'name' => 'School Admin',
            'email' => 'admin@ccalipa.edu.ph',
        ]);
    }

    public function test_parent_can_submit_positive_feedback_and_it_stores_clean_sentiment(): void
    {
        $response = $this->actingAs($this->parentUser)->post(route('parent.feedback.store'), [
            'category' => 'System/Portal',
            'subject'  => 'Great Portal Experience',
            'message'  => 'Napakaganda ng sistema at napapadali ang mga gawain namin araw-araw.',
            'rating'   => 5,
        ]);

        $response->assertRedirect(route('parent.feedback.index'));
        $this->assertDatabaseHas('feedback', [
            'parent_id' => $this->parentRecord->id,
            'category'  => 'System/Portal',
            'subject'   => 'Great Portal Experience',
            'rating'    => 5,
            'status'    => 'pending',
        ]);

        $feedback = Feedback::where('subject', 'Great Portal Experience')->first();
        $this->assertNotNull($feedback);
        $this->assertSame('positive', $feedback->sentiment['label']);
    }

    public function test_negative_feedback_with_profanity_auto_censors_and_aligns_rating_to_one_star(): void
    {
        $response = $this->actingAs($this->parentUser)->post(route('parent.feedback.store'), [
            'category' => 'Facilities',
            'subject'  => 'Mga bobo kayo',
            'message'  => 'Pangit nakapakabagal at putangina ang init sa kwarto.',
            'rating'   => 5, // Parent tried giving 5 stars to a profanity-laced rant
        ]);

        $response->assertRedirect(route('parent.feedback.index'));

        $feedback = Feedback::latest()->first();
        $this->assertNotNull($feedback);

        // Verify profanity is masked
        $this->assertStringNotContainsString('bobo', strtolower($feedback->subject));
        $this->assertStringNotContainsString('putangina', strtolower($feedback->message));

        // Rating must be aligned down to 1 star (never stays 5)
        $this->assertSame(1, $feedback->rating);
        $this->assertSame('pending', $feedback->status);
        $this->assertSame('negative', $feedback->sentiment['label']);
    }

    public function test_homepage_never_displays_pending_feedback_even_if_fewer_than_three_exist(): void
    {
        Cache::forget('landing_feedbacks_pool');

        // Create pending feedback only
        Feedback::create([
            'parent_id' => $this->parentRecord->id,
            'category'  => 'Academic',
            'subject'   => 'Pending Academic Review',
            'message'   => 'Maganda ang turo ng mga guro sa baitang ito.',
            'rating'    => 5,
            'status'    => 'pending',
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);

        // Pending feedback subject must NOT be in the HTML
        $response->assertDontSee('Pending Academic Review');
        // Empty state must be visible
        $response->assertSee('No feedback yet');
    }

    public function test_homepage_never_displays_feedback_with_profanity(): void
    {
        Cache::forget('landing_feedbacks_pool');

        // Create a resolved feedback that contained profanity
        Feedback::create([
            'parent_id' => $this->parentRecord->id,
            'category'  => 'Other',
            'subject'   => 'Mga bobo',
            'message'   => 'Pangit at mabagal ang serbisyo.',
            'rating'    => 2,
            'status'    => 'resolved',
            'admin_remarks' => 'Action taken by principal.',
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);

        // Even though resolved, profane feedback is strictly filtered out of landing page
        $response->assertDontSee('b***');
        $response->assertDontSee('Pangit at mabagal');
    }

    public function test_homepage_displays_approved_commendations_with_masked_name(): void
    {
        Cache::forget('landing_feedbacks_pool');

        Feedback::create([
            'parent_id' => $this->parentRecord->id,
            'category'  => 'Academic',
            'subject'   => 'Exemplary Teaching Faculty',
            'message'   => 'Sobrang bait ng mga teachers at maayos ang turo sa Christ-Centered Academy.',
            'rating'    => 5,
            'status'    => 'resolved',
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Exemplary Teaching Faculty');
        $response->assertSee('Sobrang bait ng mga teachers');
        // Masked parent name (Maria Clara Dela Cruz -> M**** C**** D*** C***)
        $response->assertSee('Verified Parent');
        $response->assertSee('5.0');
    }

    public function test_homepage_displays_resolved_concerns_with_cca_action_taken(): void
    {
        Cache::forget('landing_feedbacks_pool');

        Feedback::create([
            'parent_id' => $this->parentRecord->id,
            'category'  => 'Facilities',
            'subject'   => 'Aircon Maintenance Request',
            'message'   => 'Mainit po sa Room 204 tuwing hapon.',
            'rating'    => 2,
            'status'    => 'resolved',
            'admin_remarks' => 'Maintenance team replaced the AC unit on Friday.',
        ]);

        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Aircon Maintenance Request');
        $response->assertSee('CCA Action Taken');
        $response->assertSee('Maintenance team replaced the AC unit on Friday.');
    }

    public function test_admin_updating_feedback_status_clears_landing_page_cache(): void
    {
        Cache::forget('landing_feedbacks_pool');

        $feedback = Feedback::create([
            'parent_id' => $this->parentRecord->id,
            'category'  => 'Academic',
            'subject'   => 'Outstanding Math Teacher',
            'message'   => 'Napakagaling magpaliwanag ng Math teacher ni bunso.',
            'rating'    => 5,
            'status'    => 'pending',
        ]);

        // First visit - feedback is pending so not visible
        $this->get('/')->assertDontSee('Outstanding Math Teacher');

        // Admin resolves feedback
        $this->actingAs($this->adminUser)->put(route('admin.feedback.update', $feedback), [
            'status' => 'resolved',
            'admin_remarks' => 'Thank you for your commendation!',
        ])->assertRedirect(route('admin.feedback.index'));

        // Next visit - immediately visible because cache was flushed upon update
        $this->get('/')->assertSee('Outstanding Math Teacher');
    }
}
