<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Services\SentimentAnalyzerService;

class SentimentAnalyticsController extends Controller
{
    /**
     * Display the parent sentiment and churn analytics dashboard.
     */
    public function index()
    {
        $feedbacks = Feedback::with('parent.user')->latest()->get();

        $totalFeedbacks = $feedbacks->count();
        $totalScore = 0;
        $positiveCount = 0;
        $neutralCount = 0;
        $negativeCount = 0;
        $ratedFeedbackCount = 0;
        $ratingTotal = 0;
        $ratingDistribution = array_fill(1, 5, 0);
        
        $riskCounts = [
            'Low Risk' => 0,
            'Medium Churn Risk' => 0,
            'High Churn Risk' => 0
        ];

        // Group sentiments by department categories
        $categoryBreakdown = [];
        $actionablePrescriptions = [];

        foreach ($feedbacks as $feedback) {
            $analysis = SentimentAnalyzerService::analyze($feedback->message, $feedback->category);
            $feedback->sentiment = $analysis;

            $rating = (int) $feedback->rating;
            if ($rating >= 1 && $rating <= 5) {
                $ratedFeedbackCount++;
                $ratingTotal += $rating;
                $ratingDistribution[$rating]++;
            }

            $totalScore += $analysis['score'];
            
            // Increment overall labels
            if ($analysis['label'] === 'positive') {
                $positiveCount++;
            } elseif ($analysis['label'] === 'negative') {
                $negativeCount++;
            } else {
                $neutralCount++;
            }

            // Increment risk predictions
            if (isset($riskCounts[$analysis['risk']])) {
                $riskCounts[$analysis['risk']]++;
            }

            // Category tracking
            $cat = ucfirst($feedback->category ?: 'General');
            if (!isset($categoryBreakdown[$cat])) {
                $categoryBreakdown[$cat] = ['positive' => 0, 'neutral' => 0, 'negative' => 0];
            }
            $categoryBreakdown[$cat][$analysis['label']]++;

            // Accumulate priority recommendations
            if (in_array($analysis['risk'], ['Medium Churn Risk', 'High Churn Risk'], true) || $analysis['label'] === 'negative') {
                $actionablePrescriptions[] = [
                    'parent' => $this->parentName($feedback),
                    'email' => $this->parentEmail($feedback),
                    'category' => $cat,
                    'message' => $feedback->message,
                    'risk' => $analysis['risk'],
                    'risk_color' => $analysis['risk_color'],
                    'score' => $analysis['score'],
                    'prescription' => $analysis['prescription'],
                    'date' => $feedback->created_at->format('M d, Y')
                ];
            }
        }

        // Calculate Satisfaction Rating Index
        $satisfactionIndex = 100;
        $averageSentimentScore = 0;
        $averageStarRating = 0;
        if ($totalFeedbacks > 0) {
            $satisfactionIndex = round((($positiveCount + ($neutralCount * 0.5)) / $totalFeedbacks) * 100);
            $averageSentimentScore = round($totalScore / $totalFeedbacks, 2);
        }
        if ($ratedFeedbackCount > 0) {
            $averageStarRating = round($ratingTotal / $ratedFeedbackCount, 2);
        }

        // Prepare Category Data for ChartJS
        $chartCategories = array_keys($categoryBreakdown);
        $chartPositives = [];
        $chartNeutrals = [];
        $chartNegatives = [];

        foreach ($chartCategories as $cat) {
            $chartPositives[] = $categoryBreakdown[$cat]['positive'];
            $chartNeutrals[] = $categoryBreakdown[$cat]['neutral'];
            $chartNegatives[] = $categoryBreakdown[$cat]['negative'];
        }

        $stats = [
            'total' => $totalFeedbacks,
            'rated_count' => $ratedFeedbackCount,
            'average_star_rating' => $averageStarRating,
            'rating_distribution' => $ratingDistribution,
            'average_score' => $averageSentimentScore,
            'satisfaction_index' => $satisfactionIndex,
            'positive' => $positiveCount,
            'neutral' => $neutralCount,
            'negative' => $negativeCount,
            'low_risk' => $riskCounts['Low Risk'],
            'medium_risk' => $riskCounts['Medium Churn Risk'],
            'high_risk' => $riskCounts['High Churn Risk'],
        ];

        return view('admin.analytics.sentiment', compact(
            'stats',
            'actionablePrescriptions',
            'chartCategories',
            'chartPositives',
            'chartNeutrals',
            'chartNegatives'
        ));
    }

    /**
     * Export the sentiment, prediction, and prescription analysis to a formal CSV report.
     */
    public function exportCsv()
    {
        $fileName = 'Parent_Sentiment_Analysis_Report_' . date('Y-m-d') . '.csv';
        $feedbacks = Feedback::with('parent.user')->latest()->get();

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = [
            'Date Submitted',
            'Parent Name',
            'Parent Email',
            'Operational Category',
            'Feedback Subject',
            'Feedback MessageText',
            'Star Rating',
            'Calculated Score',
            'Sentiment Classification',
            'Predicted Churn Risk Level',
            'Prescriptive Administrative Guideline'
        ];

        $callback = function() use($columns, $feedbacks) {
            $file = fopen('php://output', 'w');
            
            // UTF-8 BOM for Microsoft Excel compliance
            fputs($file, "\xEF\xBB\xBF");
            
            fputcsv($file, $columns);

            foreach ($feedbacks as $feedback) {
                $analysis = SentimentAnalyzerService::analyze($feedback->message, $feedback->category);
                
                fputcsv($file, [
                    $feedback->created_at->format('Y-m-d H:i:s'),
                    $this->parentName($feedback),
                    $this->parentEmail($feedback),
                    ucfirst($feedback->category),
                    $feedback->subject,
                    $feedback->message,
                    $feedback->rating ?? '',
                    $analysis['score'],
                    ucfirst($analysis['label']),
                    $analysis['risk'],
                    $analysis['prescription']
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function parentName(Feedback $feedback): string
    {
        $parent = $feedback->parent;
        return $parent?->user?->name
            ?: trim(($parent?->first_name ?? '') . ' ' . ($parent?->last_name ?? ''))
            ?: 'Unknown Parent';
    }

    private function parentEmail(Feedback $feedback): string
    {
        return $feedback->parent?->user?->email
            ?: $feedback->parent?->email
            ?: 'N/A';
    }
}
