<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatbotLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class ChatbotController extends Controller
{
    public function index(Request $request)
    {
        $hasFeedback = Schema::hasColumn('chatbot_logs', 'feedback');
        $hasResponseTime = Schema::hasColumn('chatbot_logs', 'response_time_ms');

        $query = ChatbotLog::with('user');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('user_message', 'like', '%' . $search . '%')
                  ->orWhere('intent', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('status')) {
            $isResolved = $request->status === 'resolved';
            $query->where('is_resolved', $isResolved);
        }

        if ($hasFeedback && $request->filled('feedback')) {
            $query->where('feedback', $request->feedback);
        }

        $logs = $query->latest()->paginate(10)->withQueryString();
        
        $stats = [
            'total'           => ChatbotLog::count(),
            'resolved'        => ChatbotLog::where('is_resolved', true)->count(),
            'unresolved'      => ChatbotLog::where('is_resolved', false)->count(),
            'helpful'         => $hasFeedback ? ChatbotLog::where('feedback', 'helpful')->count() : 0,
            'unhelpful'       => $hasFeedback ? ChatbotLog::where('feedback', 'unhelpful')->count() : 0,
            'avg_response_ms' => $hasResponseTime ? (int) round((float) (ChatbotLog::whereNotNull('response_time_ms')->avg('response_time_ms') ?? 0)) : 0,
        ];

        return view('admin.chatbot.index', compact('logs', 'stats'));
    }

    public function destroy(ChatbotLog $log)
    {
        $log->delete();
        return redirect()->route('admin.chatbot.index')->with('success', 'Chatbot log entry deleted.');
    }

    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'log_ids' => 'required|array',
            'log_ids.*' => 'exists:chatbot_logs,id'
        ]);

        ChatbotLog::whereIn('id', $validated['log_ids'])->delete();

        return redirect()->route('admin.chatbot.index')->with('success', count($validated['log_ids']) . ' chatbot log entries deleted successfully.');
    }

    /**
     * Return pending & active live chat transfer requests for the real-time admin listener.
     */
    public function getPendingTransfers(): \Illuminate\Http\JsonResponse
    {
        $activeTransfers = Cache::get('active_chatbot_transfers', []);
        $now = now();
        $cleaned = [];
        $pendingList = [];

        foreach ($activeTransfers as $id => $item) {
            $expiresAt = Carbon::parse($item['expires_at']);
            
            // Auto-expire if past 10 minutes and still pending
            if ($item['status'] === 'pending' && $now->greaterThanOrEqualTo($expiresAt)) {
                $item['status'] = 'expired';
                $session = Cache::get("chatbot_transfer_{$id}");
                if ($session) {
                    $session['status'] = 'expired';
                    Cache::put("chatbot_transfer_{$id}", $session, now()->addHours(1));
                }
            }

            // Exclude cancelled or closed older than 10 mins
            $createdAt = Carbon::parse($item['created_at']);
            if (in_array($item['status'], ['cancelled', 'closed', 'expired']) && $now->diffInMinutes($createdAt) > 15) {
                continue;
            }

            $item['remaining_seconds'] = max(0, $now->diffInSeconds($expiresAt, false));
            $cleaned[$id] = $item;

            if ($item['status'] === 'pending' || $item['status'] === 'acknowledged') {
                $session = Cache::get("chatbot_transfer_{$id}");
                $pendingList[] = array_merge($item, [
                    'transcript' => $session['transcript'] ?? '',
                    'messages'   => $session['messages'] ?? [],
                    'admin_name' => $session['admin_name'] ?? null,
                ]);
            }
        }

        Cache::put('active_chatbot_transfers', $cleaned, now()->addHours(1));

        // Separate into Active Chats vs Pending Queue
        $activeList  = array_values(array_filter($pendingList, fn($t) => $t['status'] === 'acknowledged'));
        $pendingQueue = array_values(array_filter($pendingList, fn($t) => $t['status'] === 'pending'));

        // Sort pending FIFO (oldest request first)
        usort($pendingQueue, function ($a, $b) {
            $tA = isset($a['created_at']) ? strtotime($a['created_at']) : 0;
            $tB = isset($b['created_at']) ? strtotime($b['created_at']) : 0;
            return $tA <=> $tB;
        });

        // Enrich queue items with position and wait time
        foreach ($pendingQueue as $idx => &$item) {
            $item['queue_position'] = $idx + 1;
            $item['wait_seconds']   = $now->diffInSeconds(Carbon::parse($item['created_at']));
        }
        unset($item);

        // Combined ordered list: Active chats first, then queue in order
        $orderedTransfers = array_merge($activeList, $pendingQueue);

        return response()->json([
            'pending_count' => count($pendingQueue),
            'active_count'  => count($activeList),
            'queue'         => $pendingQueue,
            'transfers'     => $orderedTransfers,
        ]);
    }

    /**
     * Admin acknowledges/accepts a live chat transfer request.
     */
    public function acknowledgeTransfer(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'transferId' => 'required|string',
        ]);

        $transferId = $validated['transferId'];
        $session = Cache::get("chatbot_transfer_{$transferId}");

        if (!$session) {
            return response()->json(['success' => false, 'message' => 'Transfer request not found or expired.'], 404);
        }

        $adminUser = Auth::user();

        // If already acknowledged, return without duplicate system messages
        if ($session['status'] === 'acknowledged') {
            return response()->json([
                'success'   => true,
                'session'   => $session,
                'adminName' => $session['admin_name'] ?? $adminUser->name,
                'message'   => "Live chat session already active.",
            ]);
        }

        $expiresAt = Carbon::parse($session['expires_at']);
        if ($session['status'] === 'pending' && now()->greaterThanOrEqualTo($expiresAt)) {
            $session['status'] = 'expired';
            Cache::put("chatbot_transfer_{$transferId}", $session, now()->addHours(1));
            return response()->json(['success' => false, 'message' => 'Request expired: The 10-minute acknowledgment window has elapsed.'], 410);
        }

        $session['status']          = 'acknowledged';
        $session['admin_id']        = $adminUser->id;
        $session['admin_name']      = $adminUser->name;
        $session['acknowledged_at'] = now()->toIso8601String();

        $session['messages'][] = [
            'sender'      => 'system',
            'sender_name' => 'CCA Administration',
            'text'        => "{$adminUser->name} (School Administrator) has acknowledged and joined this live chat session.",
            'time'        => now()->format('g:i A'),
        ];

        Cache::put("chatbot_transfer_{$transferId}", $session, now()->addHours(1));

        // Update active transfers
        $activeTransfers = Cache::get('active_chatbot_transfers', []);
        if (isset($activeTransfers[$transferId])) {
            $activeTransfers[$transferId]['status']     = 'acknowledged';
            $activeTransfers[$transferId]['admin_name'] = $adminUser->name;
            Cache::put('active_chatbot_transfers', $activeTransfers, now()->addHours(1));
        }

        return response()->json([
            'success'   => true,
            'session'   => $session,
            'adminName' => $adminUser->name,
            'message'   => "Live chat request acknowledged successfully. You are now connected with {$session['name']}.",
        ]);
    }

    /**
     * Admin sends a message in the active live chat session.
     */
    public function sendAdminMessage(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'transferId' => 'required|string',
            'message'    => 'required|string|max:1500',
        ]);

        $session = Cache::get("chatbot_transfer_{$validated['transferId']}");
        if (!$session) {
            return response()->json(['success' => false, 'message' => 'Session not found.'], 404);
        }

        if (($session['status'] ?? '') !== 'acknowledged') {
            return response()->json(['success' => false, 'message' => 'This live chat session is closed or no longer active.'], 409);
        }

        $session['messages'][] = [
            'sender'      => 'admin',
            'sender_name' => Auth::user()->name . ' (Admin)',
            'text'        => $validated['message'],
            'time'        => now()->format('g:i A'),
        ];

        Cache::put("chatbot_transfer_{$validated['transferId']}", $session, now()->addHours(1));

        return response()->json([
            'success'  => true,
            'messages' => $session['messages'],
        ]);
    }

    /**
     * Admin closes the live chat session.
     */
    public function closeTransfer(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'transferId' => 'required|string',
        ]);

        $session = Cache::get("chatbot_transfer_{$validated['transferId']}");
        if ($session) {
            $session['status'] = 'closed';
            $session['messages'][] = [
                'sender'      => 'system',
                'sender_name' => 'CCA System',
                'text'        => "This live chat session was concluded by administrator " . Auth::user()->name . ".",
                'time'        => now()->format('g:i A'),
            ];
            Cache::put("chatbot_transfer_{$validated['transferId']}", $session, now()->addHours(1));

            $activeTransfers = Cache::get('active_chatbot_transfers', []);
            if (isset($activeTransfers[$validated['transferId']])) {
                $activeTransfers[$validated['transferId']]['status'] = 'closed';
                Cache::put('active_chatbot_transfers', $activeTransfers, now()->addHours(1));
            }
        }

        // Locate next pending transfer in queue if any
        $activeTransfers = Cache::get('active_chatbot_transfers', []);
        $pendingList = array_values(array_filter($activeTransfers, fn($t) => ($t['status'] ?? '') === 'pending'));
        $nextInQueue = null;

        if (!empty($pendingList)) {
            usort($pendingList, function ($a, $b) {
                $tA = isset($a['created_at']) ? strtotime($a['created_at']) : 0;
                $tB = isset($b['created_at']) ? strtotime($b['created_at']) : 0;
                return $tA <=> $tB;
            });
            $nextInQueue = $pendingList[0];
        }

        return response()->json([
            'success'     => true,
            'nextInQueue' => $nextInQueue,
            'message'     => 'Live chat session closed successfully.',
        ]);
    }
}
