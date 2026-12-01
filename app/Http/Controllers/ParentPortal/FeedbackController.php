<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Models\ParentRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FeedbackController extends Controller
{
    /**
     * Display a listing of feedback submitted by the parent.
     */
    public function index()
    {
        $parent = ParentRecord::where('user_id', Auth::id())->firstOrFail();
        $feedbacks = Feedback::where('parent_id', $parent->id)->latest()->get();

        return view('parent.feedback.index', compact('feedbacks', 'parent'));
    }

    /**
     * Show the form for submitting new feedback.
     */
    public function create()
    {
        $parent = ParentRecord::where('user_id', Auth::id())->firstOrFail();
        return view('parent.feedback.create', compact('parent'));
    }

    /**
     * Store a newly created feedback in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'category' => 'required|string|in:Academic,Billing & Finance,Facilities,System/Portal,Other',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|min:10',
            'rating'  => 'nullable|integer|min:1|max:5',
        ]);

        $parent = ParentRecord::where('user_id', Auth::id())->firstOrFail();
        $rating = $request->filled('rating') ? (int) $request->rating : 5;

        // Check sentiment to prevent negative/profane feedback from defaulting to inaccurate high star ratings
        $analysis = \App\Services\SentimentAnalyzerService::analyze($request->message, $request->category);
        if ($analysis['label'] === 'negative') {
            $maxAllowedRating = ($analysis['score'] <= -1.5 || $analysis['risk'] === 'High Churn Risk' || \App\Services\SentimentAnalyzerService::containsProfanity($request->subject . ' ' . $request->message)) ? 1 : 2;
            if ($rating > $maxAllowedRating) {
                $rating = $maxAllowedRating;
            }
        } elseif ($analysis['label'] === 'neutral') {
            $msgLower = strtolower($request->message);
            if ($rating == 5 && (str_contains($msgLower, 'slow') || str_contains($msgLower, 'mabagal') || str_contains($msgLower, 'damaged') || str_contains($msgLower, 'but') || str_contains($msgLower, 'pero') || str_contains($msgLower, 'kaso') || str_contains($msgLower, 'issue') || str_contains($msgLower, 'problem') || str_contains($msgLower, 'delay'))) {
                $rating = 3;
            }
        }

        $cleanSubject = \App\Services\SentimentAnalyzerService::censorProfanity($request->subject);
        $cleanMessage = \App\Services\SentimentAnalyzerService::censorProfanity($request->message);

        Feedback::create([
            'parent_id' => $parent->id,
            'category'  => $request->category,
            'subject'   => $cleanSubject,
            'message'   => $cleanMessage,
            'rating'    => $rating,
            'status'    => 'pending',
        ]);

        return redirect()->route('parent.feedback.index')->with('success', 'Your feedback has been submitted successfully and sent to administration.');
    }
}
