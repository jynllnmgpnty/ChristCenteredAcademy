<?php

namespace App\Http\Controllers;

use App\Models\CmsContent;
use App\Models\SchoolYear;
use Illuminate\Support\Facades\Cache;

class PageController extends Controller
{
    public function home()
    {
        $announcements = \App\Models\Announcement::where('is_published', true)
            ->where('target_audience', 'all')
            ->latest('published_at')
            ->take(10)
            ->get();

        $events = \App\Models\CalendarEvent::orderBy('start_date', 'asc')->get();
        $groupedEvents = $events->groupBy(function ($event) {
            return \Carbon\Carbon::parse($event->start_date)->format('F Y');
        });

        // Cached pool of up to 18 verified approved parent feedbacks (60 minutes)
        // Strictly filters for reviewed/resolved status, zero profanity, and resolved concerns
        $feedbackPool = Cache::remember('landing_feedbacks_pool', 3600, function () {
            return \App\Models\Feedback::with(['parent.user', 'parent.students'])
                ->whereIn('status', ['reviewed', 'resolved'])
                ->latest()
                ->get()
                ->filter(function ($fb) {
                    // 1. Strict safety: Never display any feedback containing raw or censored profanity
                    if ($fb->has_censored_profanity || \App\Services\SentimentAnalyzerService::containsProfanity($fb->subject . ' ' . $fb->message)) {
                        return false;
                    }

                    // 2. High rating commendations (4 or 5 stars) are always eligible
                    if ($fb->rating >= 4) {
                        return true;
                    }

                    // 3. Constructive 3-star suggestions are eligible if approved
                    if ($fb->rating == 3) {
                        return true;
                    }

                    // 4. Critical concerns (rating <= 2) are ONLY eligible if resolved with official CCA Action Taken
                    return $fb->status === 'resolved' && !empty(trim($fb->admin_remarks ?? ''));
                })
                ->take(18)
                ->values();
        });

        // Transparent Community Reviews - Rotate display slice when > 6 records exist
        $parentReviews = $feedbackPool->count() > 6
            ? $feedbackPool->shuffle()->take(6)->values()
            : $feedbackPool;

        // Calculate Authentic Trust Metrics ONLY from verified/approved clean parent evaluations
        $approvedFeedbacks = \App\Models\Feedback::whereIn('status', ['reviewed', 'resolved'])
            ->whereNotNull('rating')
            ->where('rating', '>', 0)
            ->get()
            ->filter(function ($fb) {
                return !$fb->has_censored_profanity && !\App\Services\SentimentAnalyzerService::containsProfanity($fb->subject . ' ' . $fb->message);
            });

        $totalReviewsCount = $approvedFeedbacks->count();

        // Genuine overall rating based on authentic parent evaluations (null if empty)
        $averageRating = $totalReviewsCount > 0 
            ? round($approvedFeedbacks->avg('rating'), 1) 
            : null;

        $positiveCount = $approvedFeedbacks->where('rating', '>=', 4)->count();
        $criticalCount = $approvedFeedbacks->where('rating', '<=', 2)->count();
        $positivePercent = $totalReviewsCount > 0 ? round(($positiveCount / $totalReviewsCount) * 100) : null;

        $cms = CmsContent::getPage('home')
            + CmsContent::getPage('general');

        return view('pages.home', compact(
            'announcements',
            'events',
            'groupedEvents',
            'cms',
            'parentReviews',
            'averageRating',
            'totalReviewsCount',
            'positivePercent',
            'criticalCount'
        ));
    }

    public function calendar()
    {
        $events = \App\Models\CalendarEvent::orderBy('start_date', 'asc')->get();
        $groupedEvents = $events->groupBy(function ($event) {
            return \Carbon\Carbon::parse($event->start_date)->format('F Y');
        });
        $cms = CmsContent::getPage('general');

        return view('pages.calendar', compact('events', 'groupedEvents', 'cms'));
    }

    public function about()
    {
        $cms = CmsContent::getPage('about')
            + CmsContent::getPage('general');

        return view('pages.about', compact('cms'));
    }

    public function programs()
    {
        $cms = CmsContent::getPage('programs')
            + CmsContent::getPage('general');

        return view('pages.programs', compact('cms'));
    }

    public function admissions()
    {
        $events = \App\Models\CalendarEvent::orderBy('start_date', 'asc')->get();
        $groupedEvents = $events->groupBy(function ($event) {
            return \Carbon\Carbon::parse($event->start_date)->format('F Y');
        });

        $cms = CmsContent::getPage('admissions')
            + CmsContent::getPage('general');

        return view('pages.admissions', compact('events', 'groupedEvents', 'cms'));
    }

    public function contact()
    {
        $cms = CmsContent::getPage('contact')
            + CmsContent::getPage('general');

        return view('pages.contact', compact('cms'));
    }

    public function announcements()
    {
        $announcements = \App\Models\Announcement::where('is_published', true)
            ->where(function ($query) {
                if (!\Illuminate\Support\Facades\Auth::check()) {
                    $query->where('target_audience', 'all');
                } else {
                    $role = \Illuminate\Support\Facades\Auth::user()->role;
                    if ($role === 'student') {
                        $query->whereIn('target_audience', ['all', 'students']);
                    } elseif ($role === 'teacher') {
                        $query->whereIn('target_audience', ['all', 'teachers']);
                    }
                }
            })
            ->latest('published_at')
            ->paginate(9);

        $cms = CmsContent::getPage('announcements')
            + CmsContent::getPage('general');

        $activeSchoolYear = SchoolYear::where('is_current', true)->first()
            ?? SchoolYear::orderByDesc('start_date')->first();

        return view('pages.announcements', compact('announcements', 'cms', 'activeSchoolYear'));
    }

    public function handbook()
    {
        $cms = CmsContent::getPage('general');

        return view('pages.handbook', compact('cms'));
    }

    public function terms()
    {
        $cms = CmsContent::getPage('terms')
            + CmsContent::getPage('general');

        return view('pages.terms', compact('cms'));
    }

    public function privacy()
    {
        $cms = CmsContent::getPage('privacy')
            + CmsContent::getPage('general');

        return view('pages.privacy', compact('cms'));
    }
}
