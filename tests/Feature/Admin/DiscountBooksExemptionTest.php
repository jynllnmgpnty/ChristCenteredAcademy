<?php

namespace Tests\Feature\Admin;

use App\Models\Discount;
use App\Models\FeeStructure;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\Finance\FeeAssessmentManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscountBooksExemptionTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected SchoolYear $schoolYear;
    protected FeeAssessmentManager $assessmentManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date'   => '2027-03-31',
            'is_current' => true,
        ]);

        $this->assessmentManager = app(FeeAssessmentManager::class);
    }

    /**
     * Test that Books category is completely absent from discount policy creation/editing.
     */
    public function test_books_category_is_not_present_in_discount_create_and_edit_options(): void
    {
        $discount = Discount::create([
            'name'                => 'Academic Excellence 10%',
            'code'                => 'ACAD10',
            'type'                => Discount::TYPE_PERCENTAGE,
            'amount'              => 10.00,
            'applies_to_category' => 'Tuition, OSF',
            'is_active'           => true,
            'school_year_id'      => $this->schoolYear->id,
        ]);

        $createResponse = $this->actingAs($this->admin)->get(route('admin.discounts.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertDontSee('value="Books"', false);
        $createResponse->assertSee('Textbooks &amp; instructional workbooks are publisher-supplied materials and strictly exempt', false);

        $editResponse = $this->actingAs($this->admin)->get(route('admin.discounts.edit', $discount));
        $editResponse->assertStatus(200);
        $editResponse->assertDontSee('value="Books"', false);
        $editResponse->assertSee('Textbooks &amp; instructional workbooks are publisher-supplied materials and strictly exempt', false);

        $indexResponse = $this->actingAs($this->admin)->get(route('admin.discounts.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertDontSee('<option value="Books">Books</option>', false);
    }

    /**
     * Test that a discount on 'Total' assessment strictly excludes Books from discount base & deductions.
     */
    public function test_total_assessment_discount_strictly_excludes_book_fees(): void
    {
        $student = Student::create([
            'first_name'        => 'Juan',
            'last_name'         => 'Dela Cruz',
            'student_number'    => 'CCA-2026-9901',
            'grade_level'       => 'Grade 1',
            'payment_scheme'    => 'cash',
            'school_year_id'    => $this->schoolYear->id,
            'enrollment_status' => 'enrolled',
        ]);

        // Fee Structures
        $tuitionStructure = FeeStructure::create([
            'name'           => 'Tuition Fee Grade 1',
            'grade_level'    => 'Grade 1',
            'fee_type'       => 'tuition',
            'amount'         => 20000.00,
            'school_year_id' => $this->schoolYear->id,
            'is_active'      => true,
        ]);

        $osfStructure = FeeStructure::create([
            'name'           => 'Operational Service Fee (OSF)',
            'grade_level'    => 'Grade 1',
            'fee_type'       => 'osf',
            'amount'         => 5000.00,
            'school_year_id' => $this->schoolYear->id,
            'is_active'      => true,
        ]);

        $booksStructure = FeeStructure::create([
            'name'           => 'Worktext and Textbooks Grade 1 Bundle',
            'grade_level'    => 'Grade 1',
            'fee_type'       => 'book',
            'amount'         => 6000.00,
            'school_year_id' => $this->schoolYear->id,
            'is_active'      => true,
        ]);

        // Assess fees
        $res = $this->assessmentManager->assessStudent($student, $this->schoolYear->id);
        $this->assertTrue($res['success']);

        // Verify assessed fees
        $fees = StudentFee::where('student_id', $student->id)->get();
        $this->assertCount(3, $fees);
        $this->assertEquals(31000.00, (float) $fees->sum('total_amount'));

        // Create a 10% discount on "Total"
        $discount = Discount::create([
            'name'                => 'Loyalty Discount 10%',
            'code'                => 'LOYALTY10',
            'type'                => Discount::TYPE_PERCENTAGE,
            'amount'              => 10.00,
            'applies_to_category' => 'Total', // Should exclude Books!
            'is_active'           => true,
            'school_year_id'      => $this->schoolYear->id,
        ]);

        // Apply discount policy
        $discRes = $this->assessmentManager->applyStudentDiscountPolicy(
            $student,
            $discount,
            $this->schoolYear->id,
            $this->admin,
            'Testing Books Exemption'
        );

        $this->assertTrue($discRes['success']);

        // Base amount should be 20,000 (Tuition) + 5,000 (OSF) = 25,000. 10% of 25,000 = 2,500.00
        // If books were included, it would have been 3,100.00
        $this->assertEquals(2500.00, (float) $discRes['amount']);

        // Inspect the Book student fee: MUST have 0 discount
        $bookFee = StudentFee::where('student_id', $student->id)
            ->where('fee_structure_id', $booksStructure->id)
            ->first();

        $this->assertNotNull($bookFee);
        $this->assertEquals(0.00, (float) $bookFee->discount_amount);
        $this->assertEquals(6000.00, (float) $bookFee->net_amount);
        $this->assertEquals(6000.00, (float) $bookFee->balance);

        // Inspect Tuition fee: received discount
        $tuitionFee = StudentFee::where('student_id', $student->id)
            ->where('fee_structure_id', $tuitionStructure->id)
            ->first();
        $this->assertGreaterThan(0.00, (float) $tuitionFee->discount_amount);
        $this->assertLessThan(20000.00, (float) $tuitionFee->net_amount);
    }
}
