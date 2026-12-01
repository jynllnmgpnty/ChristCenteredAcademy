<?php

namespace Tests\Feature\Admin;

use App\Models\Discount;
use App\Models\FeeStructure;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscountPolicyManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private SchoolYear $schoolYear;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Super Administrator',
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'email' => 'admin.discount@test.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $this->schoolYear = SchoolYear::create([
            'name' => 'S.Y. 2026-2027',
            'start_date' => '2026-06-01',
            'end_date' => '2027-03-31',
            'is_current' => true,
        ]);
    }

    public function test_create_view_displays_only_kinder_to_grade_6(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.discounts.create'));

        $response->assertStatus(200);
        $response->assertSee('Kindergarten');
        $response->assertSee('Grade 1');
        $response->assertSee('Grade 2');
        $response->assertSee('Grade 3');
        $response->assertSee('Grade 4');
        $response->assertSee('Grade 5');
        $response->assertSee('Grade 6');

        // Confirm Grade 7 through Grade 10 are excluded
        $response->assertDontSee('Grade 7');
        $response->assertDontSee('Grade 8');
        $response->assertDontSee('Grade 9');
        $response->assertDontSee('Grade 10');
    }

    public function test_edit_view_displays_only_kinder_to_grade_6(): void
    {
        $discount = Discount::create([
            'name' => 'Existing Scholarship',
            'code' => 'SCHOLAR_EX',
            'type' => 'percentage',
            'amount' => 15,
            'applies_to_category' => 'Tuition,OSF',
            'applicable_grade_level' => 'Grade 2',
            'school_year_id' => $this->schoolYear->id,
            'is_combinable' => true,
            'requires_approval' => true,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.discounts.edit', $discount));

        $response->assertStatus(200);
        $response->assertSee('Kindergarten');
        $response->assertSee('Grade 1');
        $response->assertSee('Grade 2');
        $response->assertSee('Grade 3');
        $response->assertSee('Grade 4');
        $response->assertSee('Grade 5');
        $response->assertSee('Grade 6');
        $response->assertSee('Live Impact Simulator');

        // Confirm Grade 7 through Grade 10 are excluded
        $response->assertDontSee('Grade 7');
        $response->assertDontSee('Grade 8');
        $response->assertDontSee('Grade 9');
        $response->assertDontSee('Grade 10');
    }

    public function test_can_create_discount_policy_with_multiple_categories(): void
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.discounts.store'), [
                'name' => 'Pastoral Multi-Category Privilege',
                'code' => 'PASTOR_MULTI',
                'type' => 'percentage',
                'amount' => 25,
                'applies_to_category' => ['Tuition', 'OSF', 'Activity Fee'],
                'applicable_grade_level' => 'Grade 3',
                'school_year_id' => $this->schoolYear->id,
                'is_combinable' => '1',
                'requires_approval' => '0',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('admin.discounts.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('discounts', [
            'code' => 'PASTOR_MULTI',
            'applies_to_category' => 'Tuition, OSF, Activity Fee',
            'applicable_grade_level' => 'Grade 3',
        ]);

        $discount = Discount::where('code', 'PASTOR_MULTI')->first();
        $this->assertEquals(['Tuition', 'OSF', 'Activity Fee'], $discount->categories_list);
    }

    public function test_can_update_discount_policy_with_multiple_categories(): void
    {
        $discount = Discount::create([
            'name' => 'Early Bird Privilege',
            'code' => 'EARLY20',
            'type' => 'fixed_amount',
            'amount' => 1000,
            'applies_to_category' => 'Tuition',
            'applicable_grade_level' => 'Grade 1',
            'school_year_id' => $this->schoolYear->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->put(route('admin.discounts.update', $discount), [
                'name' => 'Early Bird Privilege Updated',
                'type' => 'fixed_amount',
                'amount' => 1500,
                'applies_to_category' => ['Tuition', 'OSF'],
                'applicable_grade_level' => 'Grade 2',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('admin.discounts.index'));
        $response->assertSessionHas('success');

        $discount->refresh();
        $this->assertEquals('Tuition, OSF', $discount->applies_to_category);
        $this->assertEquals(['Tuition', 'OSF'], $discount->categories_list);
        $this->assertEquals('Grade 2', $discount->applicable_grade_level);
    }

    public function test_discount_applies_across_multiple_categories_in_fee_assessment(): void
    {
        $studentUser = User::create([
            'name' => 'Timmy Cruz',
            'first_name' => 'Timmy',
            'last_name' => 'Cruz',
            'email' => 'timmy.cruz@test.com',
            'role' => 'student',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'student_number' => 'SN-DISC-001',
            'lrn' => '987654321098',
            'first_name' => 'Timmy',
            'last_name' => 'Cruz',
            'grade_level' => 'Grade 3',
            'school_year_id' => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);

        $tuitionStructure = FeeStructure::create([
            'school_year_id' => $this->schoolYear->id,
            'grade_level' => 'Grade 3',
            'name' => 'Tuition Fee Grade 3',
            'fee_type' => 'tuition',
            'amount' => 20000,
            'is_active' => true,
        ]);

        $osfStructure = FeeStructure::create([
            'school_year_id' => $this->schoolYear->id,
            'grade_level' => 'Grade 3',
            'name' => 'Operational Service Fee',
            'fee_type' => 'osf',
            'amount' => 5000,
            'is_active' => true,
        ]);

        $tuitionFee = StudentFee::create([
            'student_id' => $student->id,
            'fee_structure_id' => $tuitionStructure->id,
            'school_year_id' => $this->schoolYear->id,
            'total_amount' => 20000,
            'amount_paid' => 0,
            'balance' => 20000,
            'status' => 'unpaid',
        ]);

        $osfFee = StudentFee::create([
            'student_id' => $student->id,
            'fee_structure_id' => $osfStructure->id,
            'school_year_id' => $this->schoolYear->id,
            'total_amount' => 5000,
            'amount_paid' => 0,
            'balance' => 5000,
            'status' => 'unpaid',
        ]);

        $discount = Discount::create([
            'name' => '20% Tuition & OSF Package',
            'code' => 'PKG20',
            'type' => 'percentage',
            'amount' => 20, // 20%
            'applies_to_category' => 'Tuition, OSF',
            'applicable_grade_level' => 'Grade 3',
            'school_year_id' => $this->schoolYear->id,
            'is_combinable' => true,
            'is_active' => true,
        ]);

        // Total base = 20,000 + 5,000 = 25,000. 20% discount = 5,000.
        $response = $this->actingAs($this->admin)
            ->post(route('admin.students.apply-discount', $student), [
                'discount_id' => $discount->id,
                'school_year_id' => $this->schoolYear->id,
            ]);

        $response->assertSessionHas('success');

        $tuitionFee->refresh();
        $this->assertEquals(5000, $tuitionFee->discount_amount);
    }
}
