<?php

namespace Tests\Feature\Admin;

use App\Models\Discount;
use App\Models\FeeStructure;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentDiscount;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\Finance\FeeAssessmentManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SisMultipleDiscountSelectionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected SchoolYear $schoolYear;
    protected FeeStructure $tuitionFee;
    protected FeeStructure $osfFee;
    protected Discount $siblingDiscount;
    protected Discount $osfDiscount;
    protected Discount $earlyFullDiscount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role'       => 'admin',
            'admin_role' => 'super_admin',
        ]);

        $this->schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-08-01',
            'end_date'   => '2027-05-31',
            'is_current' => true,
        ]);

        $this->tuitionFee = FeeStructure::create([
            'name'           => 'Tuition Fee',
            'fee_type'       => 'tuition',
            'grade_level'    => 'Grade 2',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 20000.00,
            'is_active'      => true,
        ]);

        $this->osfFee = FeeStructure::create([
            'name'           => 'Other School Fees (OSF)',
            'fee_type'       => 'osf',
            'grade_level'    => 'Grade 2',
            'school_year_id' => $this->schoolYear->id,
            'amount'         => 5000.00,
            'is_active'      => true,
        ]);

        $this->siblingDiscount = Discount::create([
            'name'                => '2nd Child Sibling Discount',
            'code'                => 'SIBLING2',
            'type'                => 'percentage',
            'amount'              => 20.00, // 20% on tuition = 4,000
            'applies_to_category' => 'Tuition',
            'school_year_id'      => $this->schoolYear->id,
            'is_combinable'       => true,
            'is_active'           => true,
        ]);

        $this->osfDiscount = Discount::create([
            'name'                => 'OSF - Full Payment',
            'code'                => 'OSF-FULL350',
            'type'                => 'fixed_amount',
            'amount'              => 350.00, // ₱350 fixed on OSF
            'applies_to_category' => 'OSF',
            'school_year_id'      => $this->schoolYear->id,
            'is_combinable'       => true,
            'is_active'           => true,
        ]);

        $this->earlyFullDiscount = Discount::create([
            'name'                => 'Early Enrollee - Full Payment',
            'code'                => 'EARLY-APR30-FULL',
            'type'                => 'fixed_amount',
            'amount'              => 1000.00,
            'applies_to_category' => 'all',
            'school_year_id'      => $this->schoolYear->id,
            'is_combinable'       => true,
            'is_active'           => true,
        ]);
    }

    public function test_ajax_validates_multiple_discount_codes(): void
    {
        $response = $this->actingAs($this->admin)->postJson(route('admin.discounts.validate-code'), [
            'code'        => 'SIBLING2, OSF-FULL350',
            'grade_level' => 'Grade 2',
        ]);

        $response->assertOk();
        $response->assertJson([
            'valid'         => true,
            'has_discounts' => true,
        ]);
        $response->assertJsonCount(2, 'discounts');
    }

    public function test_registering_student_with_multiple_discounts_applies_both_policies(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.students.store'), [
            'student_number'        => '2026-0099',
            'first_name'            => 'Maria',
            'last_name'             => 'Santos',
            'grade_level'           => 'Grade 2',
            'payment_scheme'        => 'installment',
            'discount_code'         => 'SIBLING2, OSF-FULL350',
            'school_year_id'        => $this->schoolYear->id,
            'guardian_name'         => 'Pedro Santos',
            'guardian_phone'        => '09171234567',
            'guardian_email'        => 'pedro.santos@gmail.com',
            'guardian_relationship' => 'Father',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $student = Student::where('first_name', 'Maria')->where('last_name', 'Santos')->first();
        $this->assertNotNull($student);
        $this->assertEquals('SIBLING2, OSF-FULL350', $student->discount_code);

        // Check StudentDiscount records
        $this->assertEquals(2, $student->studentDiscounts()->count());

        // Check Tuition Fee (20,000 - 4,000 = 16,000 balance)
        $tuition = StudentFee::where('student_id', $student->id)
            ->where('fee_structure_id', $this->tuitionFee->id)
            ->first();
        $this->assertEquals(4000.00, (float) $tuition->discount_amount);
        $this->assertEquals(16000.00, (float) $tuition->balance);

        // Check OSF Fee (5,000 - 350 = 4,650 balance)
        $osf = StudentFee::where('student_id', $student->id)
            ->where('fee_structure_id', $this->osfFee->id)
            ->first();
        $this->assertEquals(350.00, (float) $osf->discount_amount);
        $this->assertEquals(4650.00, (float) $osf->balance);
    }

    public function test_applying_multiple_discounts_via_student_show_page(): void
    {
        $student = Student::create([
            'first_name'        => 'Juan',
            'last_name'         => 'Dela Cruz',
            'student_number'    => '2026-0001',
            'grade_level'       => 'Grade 2',
            'school_year_id'    => $this->schoolYear->id,
            'payment_scheme'    => 'installment',
            'enrollment_status' => 'enrolled',
        ]);

        app(FeeAssessmentManager::class)->assessStudent($student, $this->schoolYear->id);

        $response = $this->actingAs($this->admin)->post(route('admin.students.apply-discount', $student), [
            'discount_ids'   => [$this->siblingDiscount->id, $this->osfDiscount->id],
            'school_year_id' => $this->schoolYear->id,
            'remarks'        => 'Approved by Admin',
        ]);

        $response->assertSessionHas('success');
        $this->assertEquals(2, $student->studentDiscounts()->count());
        $this->assertStringContainsString('SIBLING2', $student->fresh()->discount_code);
        $this->assertStringContainsString('OSF-FULL350', $student->fresh()->discount_code);
    }

    public function test_revoking_one_discount_preserves_other_discounts(): void
    {
        $student = Student::create([
            'first_name'        => 'Ana',
            'last_name'         => 'Reyes',
            'student_number'    => '2026-0002',
            'grade_level'       => 'Grade 2',
            'school_year_id'    => $this->schoolYear->id,
            'payment_scheme'    => 'installment',
            'discount_code'     => 'SIBLING2, OSF-FULL350',
            'enrollment_status' => 'enrolled',
        ]);

        app(FeeAssessmentManager::class)->reassessStudentFinancials($student, $this->schoolYear->id, 'SIBLING2, OSF-FULL350');

        $this->assertEquals(2, $student->studentDiscounts()->count());

        $sdToRemove = StudentDiscount::where('student_id', $student->id)
            ->where('discount_id', $this->siblingDiscount->id)
            ->first();

        $response = $this->actingAs($this->admin)->delete(route('admin.student-discounts.destroy', $sdToRemove));
        $response->assertSessionHas('success');

        // Sibling discount removed, OSF discount remains
        $this->assertEquals(1, $student->studentDiscounts()->count());
        $this->assertEquals('OSF-FULL350', $student->fresh()->discount_code);

        // Tuition balance restored to full 20,000
        $tuition = StudentFee::where('student_id', $student->id)
            ->where('fee_structure_id', $this->tuitionFee->id)
            ->first();
        $this->assertEquals(0.00, (float) $tuition->discount_amount);
        $this->assertEquals(20000.00, (float) $tuition->balance);

        // OSF discount still intact
        $osf = StudentFee::where('student_id', $student->id)
            ->where('fee_structure_id', $this->osfFee->id)
            ->first();
        $this->assertEquals(350.00, (float) $osf->discount_amount);
        $this->assertEquals(4650.00, (float) $osf->balance);
    }
}
