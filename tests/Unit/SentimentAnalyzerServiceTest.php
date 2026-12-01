<?php

namespace Tests\Unit;

use App\Services\SentimentAnalyzerService;
use PHPUnit\Framework\TestCase;

class SentimentAnalyzerServiceTest extends TestCase
{
    public function test_feedback_categories_are_normalized_for_risk_analysis(): void
    {
        $analysis = SentimentAnalyzerService::analyze('The billing process is terrible.', 'Billing & Finance');

        $this->assertSame('negative', $analysis['label']);
        $this->assertSame('High Churn Risk', $analysis['risk']);
        $this->assertSame('billing', SentimentAnalyzerService::normalizeCategory('Billing & Finance'));
    }

    public function test_scores_are_clamped_to_the_documented_range(): void
    {
        $analysis = SentimentAnalyzerService::analyze(
            'excellent wonderful amazing outstanding perfect superb',
            'Academic'
        );

        $this->assertEquals(3, $analysis['score']);
    }

    public function test_neutral_academic_feedback_is_medium_risk(): void
    {
        $analysis = SentimentAnalyzerService::analyze('Please review this request.', 'Academic');

        $this->assertSame('neutral', $analysis['label']);
        $this->assertSame('Medium Churn Risk', $analysis['risk']);
    }
}
