<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\Security\AuditArchiveService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AuditTrailController extends Controller
{
    protected AuditArchiveService $archiveService;

    public function __construct(AuditArchiveService $archiveService)
    {
        $this->archiveService = $archiveService;
    }

    /**
     * Display a listing of system audit trails.
     */
    public function index(Request $request)
    {
        $query = AuditLog::with('user');

        // Search Filter (Description, Username, IP Address)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('user_name', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        // Action Filter
        if ($request->filled('action_type')) {
            $query->where('action', $request->action_type);
        }

        // Role Filter
        if ($request->filled('role')) {
            $query->where('user_role', $request->role);
        }

        // Date Filter
        if ($request->filled('date')) {
            switch ($request->date) {
                case 'today':
                    $query->whereDate('created_at', Carbon::today());
                    break;
                case 'yesterday':
                    $query->whereDate('created_at', Carbon::yesterday());
                    break;
                case 'week':
                    $query->where('created_at', '>=', Carbon::now()->subWeek());
                    break;
                case 'month':
                    $query->where('created_at', '>=', Carbon::now()->subMonth());
                    break;
            }
        }

        // Paginate logs
        $logs = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        // Unique actions for filters
        $actionTypes = AuditLog::select('action')->distinct()->pluck('action');

        // Aggregate statistics for dashboard indicators
        $stats = [
            'total' => AuditLog::count(),
            'security_alerts' => AuditLog::where('action', 'SECURITY_ALERT')->count(),
            'admin_actions' => AuditLog::where('user_role', 'admin')->count(),
            'grade_encodes' => AuditLog::where('action', 'UPDATE_GRADE')->count(),
        ];

        // Archival & Retention Metrics
        $archiveMetrics = $this->archiveService->getRetentionMetrics();

        return view('admin.audit-trails.index', compact('logs', 'actionTypes', 'stats', 'archiveMetrics'));
    }

    /**
     * Execute audit log archival and purge according to retention policy.
     */
    public function archive(Request $request)
    {
        $validated = $request->validate([
            'policy'      => 'required|string|in:30_days,60_days,90_days,180_days,365_days,custom',
            'custom_date' => 'nullable|required_if:policy,custom|date|before_or_equal:today',
            'notes'       => 'nullable|string|max:255',
        ]);

        try {
            $result = $this->archiveService->archiveAndPurge(
                $validated['policy'],
                $validated['custom_date'] ?? null,
                $validated['notes'] ?? null
            );

            if (!$result['success']) {
                return redirect()->route('admin.audit-trails.index')->with('warning', $result['message']);
            }

            return redirect()->route('admin.audit-trails.index')->with('success', $result['message']);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Audit Log Archival Failure: {$e->getMessage()}", ['trace' => $e->getTraceAsString()]);
            return redirect()->route('admin.audit-trails.index')->with('error', "Archival operation failed: {$e->getMessage()}");
        }
    }

    /**
     * Download a verified archive package.
     */
    public function downloadArchive(string $filename)
    {
        return $this->archiveService->downloadArchive($filename);
    }

    /**
     * Delete an archive file from long-term storage.
     */
    public function destroyArchive(string $filename)
    {
        $deleted = $this->archiveService->deleteArchive($filename);
        if ($deleted) {
            return redirect()->route('admin.audit-trails.index')->with('success', "Archive package [{$filename}] was permanently removed.");
        }

        return redirect()->route('admin.audit-trails.index')->with('error', "Could not delete archive package [{$filename}].");
    }
}
