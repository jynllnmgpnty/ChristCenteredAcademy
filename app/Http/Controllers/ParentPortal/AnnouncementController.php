<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\ParentRecord;
use Illuminate\Support\Facades\Auth;

class AnnouncementController extends Controller
{
    public function index()
    {
        $parent = ParentRecord::where('user_id', Auth::id())->first();

        if (!$parent) {
            return redirect()->route('home')
                ->with('error', 'Parent profile not linked to this account.');
        }

        $announcements = Announcement::with('author')
            ->where('is_published', true)
            ->whereIn('target_audience', ['all', 'students'])
            ->latest('published_at')
            ->paginate(10);

        return view('parent.announcements.index', compact('announcements'));
    }
}

