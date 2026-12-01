<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendAnnouncementParentEmailsJob;
use App\Models\Announcement;
use App\Models\User;
use App\Notifications\GeneralAnnouncementPush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AnnouncementController extends Controller
{
    public function index()
    {
        $announcements = Announcement::with('author')->latest('published_at')->paginate(10);
        return view('admin.announcements.index', compact('announcements'));
    }

    public function create()
    {
        return view('admin.announcements.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'target_audience' => 'required|in:all,students,teachers',
            'is_published' => 'boolean',
        ]);

        $announcement = new Announcement($validated);
        $announcement->created_by = Auth::id();
        
        if ($request->has('is_published')) {
            $announcement->is_published = true;
            $announcement->published_at = now();
        } else {
            $announcement->is_published = false;
        }

        $announcement->save();

        if ($announcement->is_published) {
            if (in_array($announcement->target_audience, ['all', 'students'], true)) {
                $this->notifyParents($announcement);
            }
            $this->dispatchAnnouncementNotifications($announcement);
        }

        return redirect()->route('admin.announcements.index')->with('success', 'Announcement created successfully.');
    }

    private function notifyParents(Announcement $announcement): void
    {
        try {
            $queueConnection = (string) config('queue.default', 'sync');

            // Prevent 30s HTTP timeouts from synchronous bulk SMTP loops in web requests.
            if ($queueConnection === 'sync' && !app()->runningUnitTests()) {
                $jobsTable = (string) config('queue.connections.database.table', 'jobs');
                if (Schema::hasTable($jobsTable)) {
                    SendAnnouncementParentEmailsJob::dispatch($announcement->id)->onConnection('database');
                    return;
                }

                SendAnnouncementParentEmailsJob::dispatchAfterResponse($announcement->id);
                return;
            }

            SendAnnouncementParentEmailsJob::dispatch($announcement->id);
        } catch (\Throwable $exception) {
            Log::error('Failed to dispatch parent announcement email job.', [
                'announcement_id' => $announcement->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function edit(Announcement $announcement)
    {
        return view('admin.announcements.edit', compact('announcement'));
    }

    public function update(Request $request, Announcement $announcement)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'target_audience' => 'required|in:all,students,teachers',
            'is_published' => 'boolean',
        ]);

        $wasPublished = (bool) $announcement->is_published;
        $announcement->fill($validated);

        if ($request->has('is_published')) {
            $announcement->is_published = true;
            if (!$announcement->published_at) {
                $announcement->published_at = now();
            }
        } else {
            $announcement->is_published = false;
        }

        $announcement->save();

        if ($announcement->is_published && !$wasPublished) {
            if (in_array($announcement->target_audience, ['all', 'students'], true)) {
                $this->notifyParents($announcement);
            }
            $this->dispatchAnnouncementNotifications($announcement);
        }

        return redirect()->route('admin.announcements.index')->with('success', 'Announcement updated successfully.');
    }

    private function dispatchAnnouncementNotifications(Announcement $announcement): void
    {
        if (!$announcement->is_published) {
            return;
        }

        $roles = match ($announcement->target_audience) {
            'all' => ['student', 'parent', 'teacher'],
            'students' => ['student', 'parent'],
            'teachers' => ['teacher'],
            default => ['student', 'parent', 'teacher'],
        };

        $summary = \Illuminate\Support\Str::limit(strip_tags($announcement->content), 120);

        foreach ($roles as $role) {
            $actionUrl = match ($role) {
                'parent' => route('parent.announcements.index', [], false),
                'student' => route('student.announcements.index', [], false),
                'teacher' => route('teacher.dashboard', [], false),
                default => route('announcements', [], false),
            };

            \App\Services\NotificationService::broadcastToRole(
                $role,
                "New Announcement: " . $announcement->title,
                $summary,
                category: 'announcement',
                priority: 'normal',
                actionUrl: $actionUrl,
                senderName: 'CCA Administration'
            );

            try {
                $subscribedUsers = User::where('role', $role)
                    ->whereHas('pushSubscriptions')
                    ->get();

                foreach ($subscribedUsers as $subscribedUser) {
                    $subscribedUser->notify(new GeneralAnnouncementPush(
                        $announcement->title,
                        $actionUrl
                    ));
                }
            } catch (\Throwable $e) {
                Log::warning("Announcement web push broadcast failed for role {$role}: " . $e->getMessage());
            }
        }
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();
        return redirect()->route('admin.announcements.index')->with('success', 'Announcement deleted successfully.');
    }
}
