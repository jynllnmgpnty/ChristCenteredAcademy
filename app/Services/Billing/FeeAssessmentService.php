<?php

namespace App\Services\Billing;

use App\Services\Finance\FeeAssessmentManager;

/**
 * Backward compatibility wrapper delegating to FeeAssessmentManager.
 */
class FeeAssessmentService extends FeeAssessmentManager
{
    // Inherits assessStudent, batchAssessGradeLevel, batchAssessAllEnrolled, applyDiscount, applyAdjustment
}
