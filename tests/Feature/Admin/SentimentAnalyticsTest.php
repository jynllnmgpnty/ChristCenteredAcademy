<?php

namespace Tests\Feature\Admin;

use App\Models\Feedback;
use App\Models\ParentRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SentimentAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_analytics_includes_neutral_medium_risk_feedback_without_changing_rating(): void
    {
        $admin = User::create([
            'name' => 'Analytics Admin',
            'email' => 'analytics-admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);

        $parent = ParentRecord::create([
            'first_name' => 'Fallback',
            'last_name' => 'Parent',
            'email' => 'fallback-parent@example.com',
        ]);

        $feedback = Feedback::create([
            'parent_id' => $parent->id,
            'category' => 'Academic',
            'subject' => 'Academic request',
            'message' => 'Please review this request.',
            'rating' => 5,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.analytics.sentiment'));

        $response->assertOk();
        $response->assertSee('Fallback Parent');
        $response->assertSee('1 Recommended Action');
        $response->assertSee('Average Parent Rating');
        $response->assertSee('5.00');
        $response->assertSee('Parent Star Rating Distribution');
        $this->assertSame(5, $feedback->fresh()->rating);
    }

    public function test_csv_export_includes_submitted_star_rating(): void
    {
        $admin = User::create([
            'name' => 'Export Admin',
            'email' => 'export-admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'is_active' => true,
        ]);

        $parent = ParentRecord::create([
            'first_name' => 'CSV',
            'last_name' => 'Parent',
            'email' => 'csv-parent@example.com',
        ]);

        Feedback::create([
            'parent_id' => $parent->id,
            'category' => 'Other',
            'subject' => 'CSV rating',
            'message' => 'The process was helpful.',
            'rating' => 4,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.analytics.sentiment.export'));

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Star Rating', $csv);
        $this->assertStringContainsString('CSV rating', $csv);
        $this->assertStringContainsString(',4,', $csv);
    }
}
