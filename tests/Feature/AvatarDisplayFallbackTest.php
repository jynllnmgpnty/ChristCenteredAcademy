<?php

namespace Tests\Feature;

use App\Models\ParentRecord;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarDisplayFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_without_avatar_displays_initials_in_dashboard(): void
    {
        $teacher = User::create([
            'name' => 'Maria Santos',
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria.santos@test.com',
            'role' => 'teacher',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $response = $this->actingAs($teacher)->get(route('teacher.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('<span>MS</span>', false);
    }

    public function test_user_with_avatar_displays_image_in_dashboard(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('maria.jpg', 100, 100);
        $path = $file->store('avatars', 'public');

        $teacher = User::create([
            'name' => 'Maria Santos',
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'email' => 'maria.avatar@test.com',
            'role' => 'teacher',
            'password' => bcrypt('password'),
            'avatar' => $path,
            'is_active' => true,
        ]);

        $response = $this->actingAs($teacher)->get(route('teacher.dashboard'));
        $response->assertStatus(200);
        $this->assertNotNull($teacher->avatar_url);
        $response->assertSee('<img src="' . $teacher->avatar_url . '"', false);
    }

    public function test_parent_profile_displays_avatar_image_when_present_and_initials_when_absent(): void
    {
        Storage::fake('public');

        $parentUser = User::create([
            'name' => 'Juan Dela Cruz',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'email' => 'juan.parent@test.com',
            'role' => 'parent',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'email' => 'juan.parent@test.com',
        ]);

        // 1. Without avatar -> shows initial
        $response = $this->actingAs($parentUser)->get(route('parent.profile.index'));
        $response->assertStatus(200);
        $response->assertSee('J');

        // 2. With avatar -> shows image
        $file = UploadedFile::fake()->image('juan.jpg', 100, 100);
        $path = $file->store('avatars', 'public');
        $parentUser->update(['avatar' => $path]);

        $responseWithAvatar = $this->actingAs($parentUser->fresh())->get(route('parent.profile.index'));
        $responseWithAvatar->assertStatus(200);
        $responseWithAvatar->assertSee('<img src="' . $parentUser->fresh()->avatar_url . '"', false);
    }

    public function test_parent_dashboard_displays_avatar_or_initials(): void
    {
        Storage::fake('public');

        $parentUser = User::create([
            'name' => 'Ana Reyes',
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'email' => 'ana.parent@test.com',
            'role' => 'parent',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Ana',
            'last_name' => 'Reyes',
            'email' => 'ana.parent@test.com',
        ]);

        // Fallback initials
        $res = $this->actingAs($parentUser)->get(route('parent.dashboard'));
        $res->assertStatus(200);
        $res->assertSee('AR');

        // With avatar image
        $file = UploadedFile::fake()->image('ana.png', 100, 100);
        $path = $file->store('avatars', 'public');
        $parentUser->update(['avatar' => $path]);

        $res2 = $this->actingAs($parentUser->fresh())->get(route('parent.dashboard'));
        $res2->assertStatus(200);
        $res2->assertSee('<img src="' . $parentUser->fresh()->avatar_url . '"', false);
    }

    public function test_admin_parent_show_displays_avatar_or_initials(): void
    {
        Storage::fake('public');

        $admin = User::create([
            'name' => 'Admin User',
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => 'admin.parentshow@test.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $parentUser = User::create([
            'name' => 'Pedro Penduko',
            'first_name' => 'Pedro',
            'last_name' => 'Penduko',
            'email' => 'pedro@test.com',
            'role' => 'parent',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id' => $parentUser->id,
            'first_name' => 'Pedro',
            'last_name' => 'Penduko',
            'email' => 'pedro@test.com',
        ]);

        // Fallback initials
        $res = $this->actingAs($admin)->get(route('admin.parents.show', $parentRecord));
        $res->assertStatus(200);
        $res->assertSee('PP');

        // With avatar
        $file = UploadedFile::fake()->image('pedro.jpg', 100, 100);
        $path = $file->store('avatars', 'public');
        $parentUser->update(['avatar' => $path]);

        $res2 = $this->actingAs($admin)->get(route('admin.parents.show', $parentRecord->fresh()));
        $res2->assertStatus(200);
        $res2->assertSee('<img src="' . $parentUser->fresh()->avatar_url . '"', false);
    }
}
