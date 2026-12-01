<?php

namespace Database\Seeders;

use App\Models\Discount;
use App\Models\FeeStructure;
use App\Models\InstallmentPolicy;
use App\Models\SchoolYear;
use Illuminate\Database\Seeder;

class FinancialPolicySeeder extends Seeder
{
    public function run(): void
    {
        $currentSy = SchoolYear::where('is_current', true)->first() ?: SchoolYear::first();
        if (!$currentSy) {
            return;
        }

        // 1. Standard CCA Discounts
        $discounts = [
            [
                'name'                  => '2nd Child Discount (20% Tuition)',
                'code'                  => 'DISC-2ND-CHILD',
                'description'           => '20% discount on Tuition Fee for the second enrolled child.',
                'type'                  => Discount::TYPE_PERCENTAGE,
                'amount'                => 20.00,
                'applies_to_category'   => 'Tuition',
                'applicable_grade_level'=> null,
                'school_year_id'        => $currentSy->id,
                'is_combinable'         => false,
                'requires_approval'     => true,
                'is_active'             => true,
            ],
            [
                'name'                  => "Pastor's Child Discount (40% Tuition)",
                'code'                  => 'DISC-PASTOR-CHILD',
                'description'           => "40% discount on Tuition Fee for Pastor's dependent.",
                'type'                  => Discount::TYPE_PERCENTAGE,
                'amount'                => 40.00,
                'applies_to_category'   => 'Tuition',
                'applicable_grade_level'=> null,
                'school_year_id'        => $currentSy->id,
                'is_combinable'         => false,
                'requires_approval'     => true,
                'is_active'             => true,
            ],
            [
                'name'                  => 'Teacher Dependent Discount (100% Tuition)',
                'code'                  => 'DISC-TEACHER-DEP',
                'description'           => '100% full tuition subsidy for faculty dependent.',
                'type'                  => Discount::TYPE_PERCENTAGE,
                'amount'                => 100.00,
                'applies_to_category'   => 'Tuition',
                'applicable_grade_level'=> null,
                'school_year_id'        => $currentSy->id,
                'is_combinable'         => false,
                'requires_approval'     => true,
                'is_active'             => true,
            ],
            [
                'name'                  => 'Early Enrollment Full Payment Discount (₱1,000)',
                'code'                  => 'DISC-EARLY-FULL',
                'description'           => '₱1,000 fixed reduction on assessment for early full payment enrollment.',
                'type'                  => Discount::TYPE_FIXED,
                'amount'                => 1000.00,
                'applies_to_category'   => 'all',
                'applicable_grade_level'=> null,
                'school_year_id'        => $currentSy->id,
                'is_combinable'         => false,
                'requires_approval'     => true,
                'is_active'             => true,
            ],
            [
                'name'                  => 'Early OSF Full Payment Discount (₱350)',
                'code'                  => 'DISC-OSF-350',
                'description'           => '₱350 fixed deduction on Other School Fees (OSF) when paid in full early.',
                'type'                  => Discount::TYPE_FIXED,
                'amount'                => 350.00,
                'applies_to_category'   => 'OSF',
                'applicable_grade_level'=> null,
                'school_year_id'        => $currentSy->id,
                'is_combinable'         => true,
                'requires_approval'     => false,
                'is_active'             => true,
            ],
            [
                'name'                  => 'Early OSF Full Payment Discount (₱750)',
                'code'                  => 'DISC-OSF-750',
                'description'           => '₱750 fixed deduction on OSF for whole-year full payment by May.',
                'type'                  => Discount::TYPE_FIXED,
                'amount'                => 750.00,
                'applies_to_category'   => 'OSF',
                'applicable_grade_level'=> null,
                'school_year_id'        => $currentSy->id,
                'is_combinable'         => true,
                'requires_approval'     => false,
                'is_active'             => true,
            ],
        ];

        foreach ($discounts as $d) {
            Discount::updateOrCreate(['code' => $d['code']], $d);
        }

        // 2. Standard CCA Installment Policies
        $policies = [
            [
                'name'                   => 'Kindergarten Standard Installment Policy',
                'grade_level'            => 'Kindergarten',
                'school_year_id'         => $currentSy->id,
                'payment_scheme'         => 'installment',
                'downpayment_amount'     => 4500.00,
                'number_of_installments' => 10,
                'frequency'              => 'monthly',
                'monthly_tuition_fee'    => 1500.00,
                'due_day_of_month'       => 15,
                'notes'                  => 'Tuition ₱1,500/mo over 10 months (June–March). OSF tranches: ₱4,500 downpayment, then ₱2,200 June, ₱2,200 July, ₱2,100 Aug. Activity Fee ₱1,900 split or paid early.',
                'is_active'              => true,
            ],
            [
                'name'                   => 'Grade 1–3 Standard Installment Policy',
                'grade_level'            => 'Grade 1',
                'school_year_id'         => $currentSy->id,
                'payment_scheme'         => 'installment',
                'downpayment_amount'     => 5600.00,
                'number_of_installments' => 10,
                'frequency'              => 'monthly',
                'monthly_tuition_fee'    => 1700.00,
                'due_day_of_month'       => 15,
                'notes'                  => 'Tuition ₱1,700/mo + Robotics ₱180/mo = ₱1,880/mo (June–March). Downpayment ₱5,000 OSF + ₱600 AF = ₱5,600. OSF remaining in June, July, August tranches of ₱2,300.',
                'is_active'              => true,
            ],
            [
                'name'                   => 'Grade 2 Standard Installment Policy',
                'grade_level'            => 'Grade 2',
                'school_year_id'         => $currentSy->id,
                'payment_scheme'         => 'installment',
                'downpayment_amount'     => 5600.00,
                'number_of_installments' => 10,
                'frequency'              => 'monthly',
                'monthly_tuition_fee'    => 1700.00,
                'due_day_of_month'       => 15,
                'notes'                  => 'Tuition ₱1,700/mo + Robotics ₱180/mo = ₱1,880/mo (June–March).',
                'is_active'              => true,
            ],
            [
                'name'                   => 'Grade 3 Standard Installment Policy',
                'grade_level'            => 'Grade 3',
                'school_year_id'         => $currentSy->id,
                'payment_scheme'         => 'installment',
                'downpayment_amount'     => 5600.00,
                'number_of_installments' => 10,
                'frequency'              => 'monthly',
                'monthly_tuition_fee'    => 1700.00,
                'due_day_of_month'       => 15,
                'notes'                  => 'Tuition ₱1,700/mo + Robotics ₱180/mo = ₱1,880/mo (June–March).',
                'is_active'              => true,
            ],
            [
                'name'                   => 'Grade 4–6 Standard Installment Policy',
                'grade_level'            => 'Grade 6',
                'school_year_id'         => $currentSy->id,
                'payment_scheme'         => 'installment',
                'downpayment_amount'     => 5600.00,
                'number_of_installments' => 10,
                'frequency'              => 'monthly',
                'monthly_tuition_fee'    => 1900.00,
                'due_day_of_month'       => 15,
                'notes'                  => 'Tuition ₱1,900/mo + Robotics ₱180/mo = ₱2,080/mo (June–March).',
                'is_active'              => true,
            ],
            [
                'name'                   => 'Universal Default Installment Policy',
                'grade_level'            => 'All',
                'school_year_id'         => $currentSy->id,
                'payment_scheme'         => 'installment',
                'downpayment_amount'     => 5000.00,
                'number_of_installments' => 10,
                'frequency'              => 'monthly',
                'monthly_tuition_fee'    => null,
                'due_day_of_month'       => 15,
                'notes'                  => 'Fallback installment policy for unspecified grade levels.',
                'is_active'              => true,
            ],
        ];

        foreach ($policies as $p) {
            InstallmentPolicy::updateOrCreate(
                [
                    'school_year_id' => $p['school_year_id'],
                    'grade_level'    => $p['grade_level'],
                    'payment_scheme' => $p['payment_scheme'],
                ],
                $p
            );
        }

        // 3. Ensure Activity Fee & Robotics fee templates exist for each grade level
        $gradeLevels = ['Kindergarten', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'];
        foreach ($gradeLevels as $gl) {
            // Activity Fee
            FeeStructure::firstOrCreate(
                [
                    'school_year_id' => $currentSy->id,
                    'grade_level'    => $gl,
                    'name'           => "Activity Fee - {$gl}",
                ],
                [
                    'fee_type'    => 'OSF',
                    'amount'      => 1900.00,
                    'description' => 'Comprehensive school activities and events fee',
                    'is_active'   => true,
                ]
            );

            // Robotics Fee (Grade 1 to 6)
            if ($gl !== 'Kindergarten') {
                FeeStructure::firstOrCreate(
                    [
                        'school_year_id' => $currentSy->id,
                        'grade_level'    => $gl,
                        'name'           => "Robotics Fee - {$gl}",
                    ],
                    [
                        'fee_type'    => 'OSF',
                        'amount'      => 1800.00,
                        'description' => 'Robotics lab curriculum and materials fee',
                        'is_active'   => true,
                    ]
                );
            }
        }
    }
}

