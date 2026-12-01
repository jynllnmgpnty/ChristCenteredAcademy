<?php

namespace Tests\Feature\Parent;

use App\Models\FeeStructure;
use App\Models\ParentRecord;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentPaymentIndexLazyLoadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_payments_index_loads_without_lazy_loading_violation(): void
    {
        $schoolYear = SchoolYear::create([
            'name'       => '2026-2027',
            'start_date' => '2026-06-01',
            'end_date'   => '2027-03-31',
            'is_active'  => true,
        ]);

        $parentUser = User::create([
            'name'       => 'Parent User',
            'first_name' => 'Parent',
            'last_name'  => 'User',
            'email'      => 'parent.test@ccalipacity.edu.ph',
            'role'       => 'parent',
            'password'   => bcrypt('password'),
            'is_active'  => true,
        ]);

        $parentRecord = ParentRecord::create([
            'user_id'    => $parentUser->id,
            'first_name' => 'Parent',
            'last_name'  => 'User',
            'email'      => 'parent.test@ccalipacity.edu.ph',
            'phone'      => '09123456789',
        ]);

        $studentUser = User::create([
            'name'       => 'Child Student',
            'first_name' => 'Child',
            'last_name'  => 'Student',
            'email'      => 'child.test@ccalipacity.edu.ph',
            'role'       => 'student',
            'password'   => bcrypt('password'),
            'is_active'  => true,
        ]);

        $student = Student::create([
            'user_id'           => $studentUser->id,
            'student_number'    => 'CCA-2026-0001',
            'first_name'        => 'Child',
            'last_name'         => 'Student',
            'grade_level'       => 'Grade 1',
            'enrollment_status' => 'enrolled',
            'payment_scheme'    => 'installment',
            'school_year_id'    => $schoolYear->id,
        ]);

        $parentRecord->students()->attach($student->id, ['relationship' => 'Mother']);

        $feeStructure = FeeStructure::create([
            'name'           => 'Tuition Fee - Grade 1',
            'grade_level'    => 'Grade 1',
            'fee_type'       => 'tuition',
            'amount'         => 15000.00,
            'school_year_id' => $schoolYear->id,
            'is_active'      => true,
        ]);

        $studentFee = StudentFee::create([
            'student_id'       => $student->id,
            'fee_structure_id' => $feeStructure->id,
            'school_year_id'   => $schoolYear->id,
            'total_amount'     => 15000.00,
            'amount_paid'      => 5000.00,
            'balance'          => 10000.00,
            'status'           => 'partial',
        ]);

        $payment = Payment::create([
            'student_id'       => $student->id,
            'student_fee_id'   => $studentFee->id,
            'amount'           => 5000.00,
            'payment_date'     => now(),
            'payment_method'   => 'cash',
            'or_number'        => 'OR-2026-9999',
            'status'           => Payment::STATUS_POSTED,
            'processed_by'     => $parentUser->id,
        ]);

        PaymentAllocation::create([
            'payment_id'     => $payment->id,
            'student_fee_id' => $studentFee->id,
            'amount'         => 5000.00,
        ]);

        $response = $this->actingAs($parentUser)->get(route('parent.payments.index', ['student_id' => $student->id]));

        $response->assertStatus(200);
        $response->assertSee('Tuition Fee - Grade 1');
        $response->assertSee('OR-2026-9999');
        $response->assertSee('5,000.00');
    }
}
