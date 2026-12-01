<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Services\SentimentAnalyzerService;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    /**
     * Display a listing of the user feedback.
     */
    public function index(Request $request)
    {
        $allFeedbacks = Feedback::latest()->get();

        $positiveCount = 0;
        $neutralCount = 0;
        $negativeCount = 0;
        $highRiskCount = 0;

        foreach ($allFeedbacks as $feedback) {
            $analysis = SentimentAnalyzerService::analyze($feedback->message, $feedback->category);

            if ($analysis['label'] === 'positive') {
                $positiveCount++;
            } elseif ($analysis['label'] === 'negative') {
                $negativeCount++;
                if ($analysis['risk'] === 'High Churn Risk') {
                    $highRiskCount++;
                }
            } else {
                $neutralCount++;
            }
        }

        $totalCount = $allFeedbacks->count();
        
        // Calculate Satisfaction Index (percentage of positive/neutral vs total)
        $satisfactionIndex = 100;
        if ($totalCount > 0) {
            $satisfactionIndex = round((($positiveCount + ($neutralCount * 0.5)) / $totalCount) * 100);
        }

        $stats = [
            'total' => $totalCount,
            'pending' => $allFeedbacks->where('status', 'pending')->count(),
            'reviewed' => $allFeedbacks->where('status', 'reviewed')->count(),
            'resolved' => $allFeedbacks->where('status', 'resolved')->count(),
            'positive' => $positiveCount,
            'neutral' => $neutralCount,
            'negative' => $negativeCount,
            'high_risk' => $highRiskCount,
            'satisfaction_index' => $satisfactionIndex,
        ];

        // Paginate feedback directory
        $query = Feedback::with('parent.user')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('subject', 'like', "%{$term}%")
                  ->orWhere('message', 'like', "%{$term}%")
                  ->orWhere('category', 'like', "%{$term}%")
                  ->orWhereHas('parent.user', function ($uq) use ($term) {
                      $uq->where('name', 'like', "%{$term}%")
                         ->orWhere('email', 'like', "%{$term}%");
                  });
            });
        }

        $feedbacks = $query->paginate(10);

        foreach ($feedbacks as $feedback) {
            $feedback->sentiment = SentimentAnalyzerService::analyze($feedback->message, $feedback->category);
        }

        return view('admin.feedback.index', compact('feedbacks', 'stats'));
    }

    /**
     * Update the specified feedback (status and remarks).
     */
    public function update(Request $request, Feedback $feedback)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,reviewed,resolved',
            'admin_remarks' => 'nullable|string|max:1000',
        ]);

        $feedback->update($validated);
        \Illuminate\Support\Facades\Cache::forget('landing_feedbacks_pool');

        return redirect()->route('admin.feedback.index')
            ->with('success', 'Feedback ticket updated successfully.');
    }
}
