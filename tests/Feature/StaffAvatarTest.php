<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StaffAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_faculty_with_avatar(): void
    {
        Storage::fake('public');

        $admin = User::create([
            'name' => 'Admin User',
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => 'admin@test.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $image = UploadedFile::fake()->image('teacher_avatar.jpg', 200, 200);

        $response = $this->actingAs($admin)->post(route('admin.staff.store'), [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@ccalipacity.edu.ph',
            'phone' => '09123456789',
            'role' => 'teacher',
            'password' => 'password123',
            'avatar' => $image,
        ]);

        $response->assertRedirect(route('admin.staff.index'));

        $user = User::where('email', 'john.doe@ccalipacity.edu.ph')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->avatar);
        Storage::disk('public')->assertExists($user->avatar);
    }

    public function test_admin_can_update_faculty_avatar_and_remove(): void
    {
        Storage::fake('public');

        $admin = User::create([
            'name' => 'Admin User',
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => 'admin2@test.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        // 1. Initial creation with avatar
        $image = UploadedFile::fake()->image('initial.jpg', 200, 200);
        $path = $image->store('avatars', 'public');

        $teacher = User::create([
            'name' => 'Teacher Jane',
            'first_name' => 'Teacher',
            'last_name' => 'Jane',
            'email' => 'teacher.jane@test.com',
            'phone' => '09112233445',
            'role' => 'teacher',
            'password' => bcrypt('password'),
            'avatar' => $path,
            'is_active' => true,
        ]);

        Storage::disk('public')->assertExists($path);

        // 2. Replace avatar
        $newImage = UploadedFile::fake()->image('new.jpg', 200, 200);
        $response = $this->actingAs($admin)->put(route('admin.staff.update', $teacher), [
            'first_name' => $teacher->first_name,
            'last_name' => $teacher->last_name,
            'email' => $teacher->email,
            'phone' => $teacher->phone,
            'role' => 'teacher',
            'avatar' => $newImage,
        ]);

        $response->assertRedirect(route('admin.staff.index'));
        $teacher->refresh();

        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertExists($teacher->avatar);

        // 3. Remove avatar
        $currentAvatar = $teacher->avatar;
        $response = $this->actingAs($admin)->put(route('admin.staff.update', $teacher), [
            'first_name' => $teacher->first_name,
            'last_name' => $teacher->last_name,
            'email' => $teacher->email,
            'phone' => $teacher->phone,
            'role' => 'teacher',
            'remove_avatar' => '1',
        ]);

        $response->assertRedirect(route('admin.staff.index'));
        $teacher->refresh();

        $this->assertNull($teacher->avatar);
        Storage::disk('public')->assertMissing($currentAvatar);
    }
}
