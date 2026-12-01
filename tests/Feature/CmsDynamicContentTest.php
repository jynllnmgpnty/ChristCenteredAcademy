<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\CmsContent;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CmsDynamicContentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test public pages render dynamic CMS content properly with default fallbacks.
     */
    public function test_public_pages_render_with_cms_content(): void
    {
        $this->seed(\Database\Seeders\CmsContentSeeder::class);

        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $response->assertSee('Christ Centered Academy of Lipa City Inc.');
        $response->assertSee('Christ-Centered • DepEd Recognized');
        $response->assertSee('Kindergarten');

        $responseAbout = $this->get(route('about'));
        $responseAbout->assertStatus(200);
        $responseAbout->assertSee('We love what we do, and we do what we love.');
        $responseAbout->assertSee('Official School Profile');
        $responseAbout->assertSee('Christ-Centered Education');

        $responsePrograms = $this->get(route('programs'));
        $responsePrograms->assertStatus(200);
        $responsePrograms->assertSee('Learning That Builds Wisdom, Character, and Purpose');

        $responseAdmissions = $this->get(route('admissions'));
        $responseAdmissions->assertStatus(200);
        $responseAdmissions->assertSee('Christ-Centered Academic Journey');

        $responseContact = $this->get(route('contact'));
        $responseContact->assertStatus(200);
        $responseContact->assertSee('(043) 404-9927');

        $responseAnnouncements = $this->get(route('announcements'));
        $responseAnnouncements->assertStatus(200);
        $responseAnnouncements->assertSee('Announcements & Events');
    }

    /**
     * Test dynamic CMS content changes reflect immediately on public landing pages.
     */
    public function test_updated_cms_content_reflects_on_public_page(): void
    {
        $this->seed(\Database\Seeders\CmsContentSeeder::class);

        $admin = User::factory()->create([
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'admin_permissions' => ['*'],
            'is_active' => true,
        ]);

        $customTagline = 'Transforming Generations Through Faith and Knowledge';

        $response = $this->actingAs($admin)
            ->put(route('admin.cms.update', ['page' => 'home']), [
                'content' => [
                    'home.hero_title' => $customTagline,
                ],
            ]);

        $response->assertRedirect(route('admin.cms.index', ['page' => 'home']));

        // Check public home page reflects updated content
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee($customTagline);
    }

    /**
     * Test admin can update field via AJAX JSON request.
     */
    public function test_admin_can_update_cms_field_via_ajax(): void
    {
        $this->seed(\Database\Seeders\CmsContentSeeder::class);

        $admin = User::factory()->create([
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'admin_permissions' => ['*'],
            'is_active' => true,
        ]);

        $newBadge = 'DepEd Accredited Excellence';

        $response = $this->actingAs($admin)
            ->json('PUT', route('admin.cms.update', ['page' => 'home']), [
                'content' => [
                    'home.hero_badge' => $newBadge,
                ],
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertEquals($newBadge, CmsContent::get('home.hero_badge'));
    }

    /**
     * Test admin can flush CMS cache.
     */
    public function test_admin_can_flush_cms_cache(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'admin_role' => 'super_admin',
            'admin_permissions' => ['*'],
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.cms.clearCache'));

        $response->assertRedirect();
        $response->assertSessionHas('success');
    }
}
