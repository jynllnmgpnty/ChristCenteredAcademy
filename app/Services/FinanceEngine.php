<?php

namespace App\Services;

class FinanceEngine
{
    /**
     * Get baseline base tuition and other school fees per level.
     */
    public static function getBaseCosts(string $level): array
    {
        if (in_array(strtolower(trim($level)), ['kinder', 'kindergarten'], true)) {
            return ['tuition' => 15000.00, 'osf' => 11000.00];
        }
        if (in_array($level, ['Grade 1', 'Grade 2', 'Grade 3'])) {
            return ['tuition' => 17000.00, 'osf' => 11900.00];
        }
        return ['tuition' => 19000.00, 'osf' => 11900.00]; // Grade 4-6
    }

    /**
     * Compute progressive sibling discounts.
     * Child 1: 0% Tuition discount
     * Child 2: 20% Tuition discount
     * Child 3+: 25% Tuition discount
     * Inputs: array of siblings' grade levels
     */
    public static function calculateSiblingDiscounts(array $siblingsGradeLevels): array
    {
        $discounts = [];
        foreach ($siblingsGradeLevels as $index => $level) {
            $baseTuition = self::getBaseCosts($level)['tuition'];
            if ($index === 0) {
                $discounted = $baseTuition;
            } elseif ($index === 1) {
                $discounted = $baseTuition * 0.80; // 20% off
            } else {
                $discounted = $baseTuition * 0.75; // 25% off
            }
            $discounts[] = [
                'level' => $level,
                'base_tuition' => $baseTuition,
                'discounted_tuition' => $discounted,
                'saving' => $baseTuition - $discounted
            ];
        }
        return $discounts;
    }

    /**
     * Compute date-based Early Bird Discount.
     * Before April 30: 1000.00 PHP
     * Before May 29: 750.00 PHP
     */
    public static function getEarlyBirdDiscount(string $date): float
    {
        try {
            $parsedDate = \Carbon\Carbon::parse($date);
            $academicYear = self::academicStartYear($parsedDate);
            if ($parsedDate->lte(\Carbon\Carbon::create($academicYear, 4, 30))) {
                return 1000.00;
            }
            if ($parsedDate->lte(\Carbon\Carbon::create($academicYear, 5, 29))) {
                return 750.00;
            }
        } catch (\Exception $e) {
            // fallback if date parse fails
        }
        return 0.00;
    }

    /**
     * Generate dynamic ledger payment installments.
     * Returns a complete breakdown list of target transactions.
     */
    public static function generateLedger(string $level, float $tuitionTotal, float $osfTotal, float $activityTotal = 0.00): array
    {
        $installments = [];

        // Normalize grade level categories
        if (strpos($level, 'Grade 1') !== false || strpos($level, 'Grade 2') !== false || strpos($level, 'Grade 3') !== false || $level === 'Grades 1-3') {
            $category = 'Grades 1-3';
        } elseif (strpos($level, 'Grade 4') !== false || strpos($level, 'Grade 5') !== false || strpos($level, 'Grade 6') !== false || $level === 'Grades 4-6') {
            $category = 'Grades 4-6';
        } else {
            $category = 'Kindergarten';
        }

        // 1. Tuition divided into 10 monthly payments from June through March.
        $tuitionMonthly = round($tuitionTotal / 10, 2);
        $months = ['June', 'July', 'August', 'September', 'October', 'November', 'December', 'January', 'February', 'March'];
        $academicYear = self::academicStartYear();
        $years = array_fill_keys($months, $academicYear);
        foreach (['January', 'February', 'March'] as $month) {
            $years[$month]++;
        }
        
        $tuitionSum = 0;
        foreach ($months as $idx => $month) {
            $amt = ($idx === 9) ? ($tuitionTotal - $tuitionSum) : $tuitionMonthly;
            $tuitionSum += $amt;
            
            $installments[] = [
                'type' => 'Tuition',
                'description' => "Tuition Fee Installment — {$month}",
                'amount' => $amt,
                'due_date' => "{$month} 15, " . $years[$month]
            ];
        }

        // 2. OSF exact breakdown based on level
        // Kindergarten (₱11,000): Upon Enrollment: ₱4,500 | June 30: ₱2,200 | July 31: ₱2,200 | August 31: ₱2,100
        // Grades 1 to 6 (₱11,900): Upon Enrollment: ₱5,000 | June 30: ₱2,300 | July 31: ₱2,300 | August 31: ₱2,300
        if ($category === 'Kindergarten') {
            $osfTranches = [
                ['description' => 'Other School Fees — Upon Enrollment', 'amount' => 4500.00, 'due_date' => 'Upon Enrollment'],
                self::datedFee('June', 30, $academicYear, 2200.00),
                self::datedFee('July', 31, $academicYear, 2200.00),
                self::datedFee('August', 31, $academicYear, 2100.00)
            ];
        } else {
            $osfTranches = [
                ['description' => 'Other School Fees — Upon Enrollment', 'amount' => 5000.00, 'due_date' => 'Upon Enrollment'],
                self::datedFee('June', 30, $academicYear, 2300.00),
                self::datedFee('July', 31, $academicYear, 2300.00),
                self::datedFee('August', 31, $academicYear, 2300.00)
            ];
        }

        // Adjust OSF amounts proportionally if total is not baseline (safety fallback)
        $expectedOsfTotal = ($category === 'Kindergarten') ? 11000.00 : 11900.00;
        $scale = ($osfTotal > 0 && abs($osfTotal - $expectedOsfTotal) > 0.01) ? ($osfTotal / $expectedOsfTotal) : 1.0;

        $osfSum = 0;
        foreach ($osfTranches as $idx => $tranche) {
            $amt = ($idx === 3) ? ($osfTotal - $osfSum) : round($tranche['amount'] * $scale, 2);
            $osfSum += $amt;

            $installments[] = [
                'type' => 'OSF',
                'description' => $tranche['description'],
                'amount' => $amt,
                'due_date' => $tranche['due_date']
            ];
        }

        // 3. Activity fee divided into 4 quarterly payments (June, August, October, December)
        if ($activityTotal > 0) {
            $actQuarterly = round($activityTotal / 4, 2);
            $actMonths = ['June', 'August', 'October', 'December'];
            $actSum = 0;
            foreach ($actMonths as $idx => $m) {
                $amt = ($idx === 3) ? ($activityTotal - $actSum) : $actQuarterly;
                $actSum += $amt;
                $installments[] = [
                    'type' => 'Activity Fee',
                    'description' => "Activity Fee — Quarter " . ($idx + 1),
                    'amount' => $amt,
                    'due_date' => "{$m} 15, " . ($m === 'December' ? $academicYear : ($m === 'June' || $m === 'August' || $m === 'October' ? $academicYear : $academicYear + 1))
                ];
            }
        }

        return $installments;
    }

    private static function academicStartYear(?\Carbon\Carbon $date = null): int
    {
        $date ??= now();
        return $date->month >= 6 ? $date->year : $date->year - 1;
    }

    private static function datedFee(string $month, int $day, int $year, float $amount): array
    {
        $date = \Carbon\Carbon::create($year, \Carbon\Carbon::parse($month)->month, $day);

        return [
            'description' => 'Other School Fees — ' . $date->format('l, F j, Y'),
            'amount' => $amount,
            'due_date' => $date->format('F j, Y'),
        ];
    }
}
