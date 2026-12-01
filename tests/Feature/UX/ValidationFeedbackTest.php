<?php

namespace Tests\Feature\UX;

use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidationFeedbackTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $schoolYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name'       => 'System Admin',
            'first_name' => 'System',
            'last_name'  => 'Admin',
            'email'      => 'admin@ccalipacity.edu.ph',
            'password'   => bcrypt('Secret123!'),
            'role'       => 'admin',
            'is_active'  => true,
        ]);

        $this->schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'is_current' => true,
            'start_date' => now(),
            'end_date'   => now()->addYear(),
        ]);
    }

    public function test_validation_error_is_surfaced_in_layout_data_flash_error_attribute(): void
    {
        // Submitting an empty parent creation form triggers validation failures
        $response = $this->actingAs($this->admin)->post(route('admin.parents.store'), [
            'first_name' => '',
            'last_name'  => '',
        ]);

        $response->assertSessionHasErrors(['first_name', 'last_name']);

        // Follow the redirect to verify layout attributes contain the error message and field keys
        $redirectResponse = $this->actingAs($this->admin)->get(route('admin.parents.create'));
        $redirectResponse->assertOk();

        // Must NOT fail silently: Layout must surface data-flash-error and data-errors-fields
        $redirectResponse->assertSee('data-flash-error="The first name field is required."', false);
        $redirectResponse->assertSee('data-errors-fields="[&quot;first_name&quot;,&quot;last_name&quot;]"', false);
    }
}

