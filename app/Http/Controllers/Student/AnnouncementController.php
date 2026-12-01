<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Announcement;

class AnnouncementController extends Controller
{
    public function index()
    {
        $announcements = Announcement::with('author')
            ->where('is_published', true)
            ->whereIn('target_audience', ['all', 'students'])
            ->latest('published_at')
            ->paginate(10);

        return view('student.announcements.index', compact('announcements'));
    }
}
