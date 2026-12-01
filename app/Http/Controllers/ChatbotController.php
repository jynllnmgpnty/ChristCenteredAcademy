<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatbotQueryRequest;
use App\Models\ChatbotLog;
use App\Models\Contact;
use App\Services\Chatbot\HandbookRAGService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatbotController extends Controller
{
    protected HandbookRAGService $ragService;

    public function __construct(HandbookRAGService $ragService)
    {
        $this->ragService = $ragService;
    }

    /**
     * Scope a client conversation identifier to the authenticated user or active session
     * so cache-backed history cannot be read or poisoned across sessions.
     */
    protected function resolveScopedConversationId(Request $request, ?string $rawConversationId): string
    {
        $clientConv = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $rawConversationId);
        $clientConv = Str::limit($clientConv, 64, '');
        if ($clientConv === '') {
            $clientConv = (string) Str::uuid();
        }

        if (Auth::check()) {
            $ownerScope = 'u_' . Auth::id();
        } elseif ($request->hasSession() && $request->cookies->has((string) config('session.cookie'))) {
            $ownerScope = 's_' . $request->session()->getId();
        } else {
            $ownerScope = 'g_' . sha1((string) $request->ip() . '|' . (string) $request->userAgent());
        }

        return sha1($ownerScope . '|' . $clientConv);
    }

    /**
     * Verify caller ownership of a Live Chat transfer session via owner user ID or secret token.
     */
    protected function authorizeTransferSession(Request $request, array $session): bool
    {
        if (Auth::check() && isset($session['owner_user_id']) && (int) $session['owner_user_id'] === (int) Auth::id()) {
            return true;
        }

        $providedToken = (string) ($request->header('X-Transfer-Token') ?: $request->input('transferToken', ''));
        $storedHash = (string) ($session['secret_token_hash'] ?? '');

        if ($providedToken !== '' && $storedHash !== '') {
            return hash_equals($storedHash, hash('sha256', $providedToken));
        }

        return false;
    }

    /**
     * Handle incoming conversational chatbot queries using the CCA Handbook RAG pipeline.
     */
    public function handle(ChatbotQueryRequest $request): \Illuminate\Http\JsonResponse
    {
        $validated      = $request->validated();
        $rawMessage     = (string) ($validated['message'] ?? '');
        $conversationId = (string) ($validated['conversationId'] ?? '');
        $scopedConvId   = $this->resolveScopedConversationId($request, $conversationId ?: null);
        $userRole       = Auth::check() ? (string) Auth::user()->role : 'guest';
        $userName       = Auth::check() ? (string) Auth::user()->name : null;

        if (empty(trim($rawMessage))) {
            $emptyResult = $this->ragService->answer('', $scopedConvId, $userRole, $userName);
            return response()->json([
                'reply'          => $emptyResult['reply'],
                'answer'         => $emptyResult['reply'],
                'offerHandoff'   => false,
                'sources'        => [],
                'suggestions'    => $emptyResult['suggestions'] ?? [],
                'conversationId' => $conversationId ?: $scopedConvId,
                'intent'         => 'empty_message',
                'resolved'       => true,
            ]);
        }

        $startedAt = microtime(true);

        try {
            $result = $this->ragService->answer($rawMessage, $scopedConvId, $userRole, $userName);
            $responseTimeMs = max(1, (int) round((microtime(true) - $startedAt) * 1000));
            $logId = null;

            // Log interaction for analytics and administrative review
            try {
                $log = ChatbotLog::create([
                    'user_id'          => Auth::id(),
                    'user_role'        => $userRole,
                    'user_message'     => $rawMessage,
                    'intent'           => $result['intent'] ?? 'handbook_rag',
                    'bot_response'     => $result['reply'],
                    'is_resolved'      => $result['resolved'] ?? true,
                    'response_time_ms' => $responseTimeMs,
                ]);
                $logId = $log->id;

                if ($request->hasSession()) {
                    $ownedLogs = $request->session()->get('chatbot_owned_log_ids', []);
                    $ownedLogs[] = $log->id;
                    if (count($ownedLogs) > 50) {
                        $ownedLogs = array_slice($ownedLogs, -50);
                    }
                    $request->session()->put('chatbot_owned_log_ids', $ownedLogs);
                }
            } catch (\Throwable $dbException) {
                Log::warning('Could not log chatbot interaction', ['error' => $dbException->getMessage()]);
            }

            return response()->json([
                'reply'          => $result['reply'],
                'answer'         => $result['reply'],
                'offerHandoff'   => $result['offerHandoff'] ?? false,
                'sources'        => $result['sources'] ?? [],
                'suggestions'    => $result['suggestions'] ?? [],
                'conversationId' => $conversationId ?: $scopedConvId,
                'intent'         => $result['intent'] ?? 'handbook_rag',
                'resolved'       => $result['resolved'] ?? true,
                'logId'          => $logId,
                'responseTimeMs' => $responseTimeMs,
            ]);

        } catch (\Throwable $e) {
            Log::error('Chatbot RAG processing error', [
                'message' => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json([
                'reply'          => "I'm having difficulty accessing the school information right now. Would you like to connect with a CCA administrator who can assist you directly?",
                'answer'         => "I'm having difficulty accessing the school information right now. Would you like to connect with a CCA administrator who can assist you directly?",
                'offerHandoff'   => true,
                'sources'        => [],
                'conversationId' => $conversationId,
                'intent'         => 'error_fallback',
                'resolved'       => false,
            ], 500);
        }
    }

    /**
     * Record user helpfulness feedback (thumbs up / down) on a specific chatbot reply.
     */
    public function submitFeedback(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'logId'    => 'required|integer|exists:chatbot_logs,id',
            'feedback' => 'required|string|in:helpful,unhelpful',
        ]);

        $log = ChatbotLog::findOrFail($validated['logId']);
        if ($log->user_id !== null) {
            $isOwner = Auth::check() && (int) $log->user_id === (int) Auth::id();
        } else {
            $ownedLogs = $request->hasSession() ? (array) $request->session()->get('chatbot_owned_log_ids', []) : [];
            $isOwner = in_array((int) $log->id, array_map('intval', $ownedLogs), true);
        }

        if (!$isOwner) {
            return response()->json(['success' => false, 'message' => 'Unauthorized feedback target.'], 403);
        }

        $log->update(['feedback' => $validated['feedback']]);

        return response()->json([
            'success'  => true,
            'feedback' => $validated['feedback'],
        ]);
    }

    /**
     * Submit an official Live Support / Administrator handoff request.
     */
    public function handoff(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'email'          => 'required|email|max:255',
            'phone'          => 'nullable|string|max:50',
            'concern'        => 'required|string|max:3000',
            'conversationId' => 'nullable|string|max:100',
        ]);

        $conversationId = $validated['conversationId'] ?? '';
        $scopedConvId = $conversationId ? $this->resolveScopedConversationId($request, $conversationId) : '';
        $history = $scopedConvId ? Cache::get("chatbot_conv_{$scopedConvId}", []) : [];

        $transcriptLines = [];
        foreach ($history as $turn) {
            $sender = $turn['role'] === 'user' ? 'User' : 'Assistant';
            $transcriptLines[] = "[{$sender}]: " . strip_tags($turn['text']);
        }
        $transcript = !empty($transcriptLines) ? implode("\n", $transcriptLines) : 'No prior in-chat transcript recorded.';

        $phoneText = !empty($validated['phone']) ? "Phone: " . $validated['phone'] . "\n" : "";

        $fullMessage = "CCA LIVE SUPPORT HANDOFF REQUEST\n"
            . "----------------------------------------\n"
            . "Inquirer: {$validated['name']}\n"
            . "Email: {$validated['email']}\n"
            . $phoneText
            . "Date & Time: " . now()->format('F d, Y - h:i A') . "\n\n"
            . "Specific Concern:\n"
            . $validated['concern'] . "\n\n"
            . "--- Recent Chatbot Transcript ---\n"
            . $transcript;

        $referenceId = 'CCA-REQ-' . strtoupper(Str::random(6));

        try {
            Contact::create([
                'name'    => $validated['name'],
                'email'   => $validated['email'],
                'subject' => "[Support Request {$referenceId}] " . Str::limit($validated['concern'], 50),
                'message' => $fullMessage,
                'is_read' => false,
            ]);

            // Log handoff event
            try {
                ChatbotLog::create([
                    'user_id'      => Auth::id(),
                    'user_message' => "[ADMIN HANDOFF] " . $validated['concern'],
                    'intent'       => 'admin_handoff_submitted',
                    'bot_response' => "Request {$referenceId} submitted to administration.",
                    'is_resolved'  => true,
                ]);
            } catch (\Throwable $e) {}

            return response()->json([
                'success'     => true,
                'referenceId' => $referenceId,
                'message'     => "Your support request has been successfully submitted to the CCA administration (Ref: {$referenceId}). An authorized staff member will review your inquiry and reach out to you shortly.",
            ]);

        } catch (\Throwable $e) {
            Log::error('Support handoff submission error', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => "Unable to submit your request at this moment. You may reach our Business Office directly at (043) 404-9927 or ccalipainc@gmail.com.",
            ], 500);
        }
    }

    /**
     * Initiate a Live Chat Transfer request to CCA Administrators with a 10-minute acknowledgment window.
     */
    public function requestTransfer(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'email'          => 'required|email|max:255',
            'phone'          => 'nullable|string|max:50',
            'concern'        => 'required|string|max:3000',
            'conversationId' => 'nullable|string|max:100',
        ]);

        $transferId    = 'LIVE-' . strtoupper(Str::random(8));
        $transferToken = Str::random(32);
        $expiresAt     = now()->addMinutes(10);

        // Fetch recent conversation history (strictly session/user scoped)
        $convId = $validated['conversationId'] ?? '';
        $scopedConvId = $convId ? $this->resolveScopedConversationId($request, $convId) : '';
        $history = $scopedConvId ? Cache::get("chatbot_conv_{$scopedConvId}", []) : [];
        $transcriptLines = [];
        foreach ($history as $turn) {
            $sender = $turn['role'] === 'user' ? 'User' : 'Assistant';
            $transcriptLines[] = "[{$sender}]: " . strip_tags($turn['text']);
        }
        $transcript = !empty($transcriptLines) ? implode("\n", $transcriptLines) : 'No prior in-chat transcript.';

        $sessionData = [
            'id'                => $transferId,
            'secret_token_hash' => hash('sha256', $transferToken),
            'owner_user_id'     => Auth::id(),
            'name'              => $validated['name'],
            'email'             => $validated['email'],
            'phone'             => $validated['phone'] ?? null,
            'concern'           => $validated['concern'],
            'conversationId'    => $convId,
            'transcript'        => $transcript,
            'user_id'           => Auth::id(),
            'role'              => Auth::check() ? Auth::user()->role : 'guest',
            'status'            => 'pending', // 'pending', 'acknowledged', 'expired', 'closed'
            'admin_id'          => null,
            'admin_name'        => null,
            'messages'          => [
                [
                    'sender'      => 'system',
                    'sender_name' => 'CCA System',
                    'text'        => "Live chat requested. Awaiting administrator acknowledgment (10-minute window).",
                    'time'        => now()->format('g:i A'),
                ]
            ],
            'created_at'     => now()->toIso8601String(),
            'expires_at'     => $expiresAt->toIso8601String(),
        ];

        // Store session in Cache for 1 hour
        Cache::put("chatbot_transfer_{$transferId}", $sessionData, now()->addHours(1));

        // Register in active list
        $activeTransfers = Cache::get('active_chatbot_transfers', []);
        $activeTransfers[$transferId] = [
            'id'         => $transferId,
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'phone'      => $validated['phone'] ?? null,
            'concern'    => Str::limit($validated['concern'], 120),
            'status'     => 'pending',
            'created_at' => now()->toIso8601String(),
            'expires_at' => $expiresAt->toIso8601String(),
        ];
        Cache::put('active_chatbot_transfers', $activeTransfers, now()->addHours(1));

        // Create Contact record for persistence in the admin dashboard queue
        try {
            Contact::create([
                'name'    => $validated['name'],
                'email'   => $validated['email'],
                'subject' => "[Live Support Request {$transferId}] " . Str::limit($validated['concern'], 50),
                'message' => "CCA LIVE CHAT TRANSFER REQUEST\n"
                    . "----------------------------------------\n"
                    . "Transfer Reference: {$transferId}\n"
                    . "Inquirer: {$validated['name']}\n"
                    . "Email: {$validated['email']}\n"
                    . ($validated['phone'] ? "Phone: {$validated['phone']}\n" : "")
                    . "Time: " . now()->format('F d, Y - h:i A') . "\n"
                    . "Expiry: 10 minutes from request (" . $expiresAt->format('h:i A') . ")\n\n"
                    . "Inquiry / Concern:\n" . $validated['concern'] . "\n\n"
                    . "--- Chatbot Context ---\n" . $transcript,
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            Log::warning("Could not persist contact ticket for live chat transfer {$transferId}", ['error' => $e->getMessage()]);
        }

        // Calculate initial queue position
        $queueMetrics = $this->calculateQueueMetrics($transferId);

        // Notify Admins via System Notifications
        try {
            $queueAlert = $queueMetrics['queuePosition'] > 1 ? " (Queue Position: #{$queueMetrics['queuePosition']})" : "";
            \App\Services\NotificationService::broadcastToRole(
                'admin',
                "🔔 Live Chat Transfer Request {$queueAlert} ({$transferId})",
                "{$validated['name']} requested a live chat regarding: " . Str::limit($validated['concern'], 80),
                'message',
                'urgent',
                route('admin.dashboard', ['livechat' => $transferId], false)
            );
        } catch (\Throwable $e) {
            Log::warning("Could not broadcast admin notification for live chat transfer {$transferId}", ['error' => $e->getMessage()]);
        }

        // Log in ChatbotLog
        try {
            ChatbotLog::create([
                'user_id'      => Auth::id(),
                'user_message' => "[LIVE CHAT REQUEST {$transferId}] " . $validated['concern'],
                'intent'       => 'live_chat_requested',
                'bot_response' => "Live chat requested (Ref: {$transferId}). Queue Position: #{$queueMetrics['queuePosition']}.",
                'is_resolved'  => false,
            ]);
        } catch (\Throwable $e) {}

        $queueMsg = $queueMetrics['queuePosition'] > 1
            ? "You have been placed in the CCA live chat queue (Position #{$queueMetrics['queuePosition']} of {$queueMetrics['totalInQueue']}). Please wait while administrators attend to prior inquirers."
            : "Your request has been forwarded to the CCA administration. Please wait while an administrator acknowledges your live chat.";

        return response()->json(array_merge([
            'success'          => true,
            'transferId'       => $transferId,
            'transferToken'    => $transferToken,
            'expiresAt'        => $expiresAt->toIso8601String(),
            'timeLimitSeconds' => 600,
            'message'          => $queueMsg,
        ], $queueMetrics));
    }

    /**
     * Compute current queue position and wait metrics for a given transfer request.
     */
    protected function calculateQueueMetrics(string $transferId): array
    {
        $activeTransfers = Cache::get('active_chatbot_transfers', []);
        $now = now();

        $pendingList = [];
        $activeCount = 0;

        foreach ($activeTransfers as $id => $item) {
            $status = $item['status'] ?? 'pending';
            if ($status === 'acknowledged') {
                $activeCount++;
            } elseif ($status === 'pending') {
                $expiresAt = isset($item['expires_at']) ? \Carbon\Carbon::parse($item['expires_at']) : null;
                // Only consider non-expired pending items
                if (!$expiresAt || $now->lessThan($expiresAt)) {
                    $pendingList[$id] = $item;
                }
            }
        }

        // Sort pending items chronologically by created_at (FIFO queue)
        uasort($pendingList, function ($a, $b) {
            $tA = isset($a['created_at']) ? strtotime($a['created_at']) : 0;
            $tB = isset($b['created_at']) ? strtotime($b['created_at']) : 0;
            return $tA <=> $tB;
        });

        $sortedIds = array_keys($pendingList);
        $index = array_search($transferId, $sortedIds);

        $queuePosition = ($index !== false) ? ($index + 1) : 0;
        $totalInQueue  = count($pendingList);
        $peopleAhead   = max(0, $queuePosition - 1);
        $estimatedWaitMinutes = ($queuePosition > 1) ? max(2, $peopleAhead * 4) : 0;

        return [
            'queuePosition'        => $queuePosition,
            'totalInQueue'         => $totalInQueue,
            'peopleAhead'          => $peopleAhead,
            'activeChatsCount'     => $activeCount,
            'estimatedWaitMinutes' => $estimatedWaitMinutes,
            'isNextInLine'         => ($queuePosition === 1),
        ];
    }

    /**
     * Poll the status of a live chat transfer request (handles queue progression and 10-minute timeout check).
     */
    public function checkTransferStatus(Request $request): \Illuminate\Http\JsonResponse
    {
        $transferId = (string) $request->input('transferId', '');
        if (empty($transferId)) {
            return response()->json(['status' => 'not_found', 'message' => 'Missing transfer ID.'], 400);
        }

        $session = Cache::get("chatbot_transfer_{$transferId}");
        if (!$session) {
            return response()->json(['status' => 'not_found', 'message' => 'Transfer request session not found or expired.'], 404);
        }

        if (!$this->authorizeTransferSession($request, $session)) {
            return response()->json(['status' => 'unauthorized', 'message' => 'Unauthorized access to this live chat session.'], 403);
        }

        $queueMetrics = $this->calculateQueueMetrics($transferId);
        $expiresAt = \Carbon\Carbon::parse($session['expires_at']);
        $now = now();

        // If user is queued behind others (queuePosition > 1), keep extending their window so they aren't prematurely dropped
        if ($session['status'] === 'pending' && $queueMetrics['queuePosition'] > 1) {
            if ($now->diffInMinutes($expiresAt, false) < 6) {
                $expiresAt = $now->copy()->addMinutes(10);
                $session['expires_at'] = $expiresAt->toIso8601String();
                Cache::put("chatbot_transfer_{$transferId}", $session, now()->addHours(1));

                $activeTransfers = Cache::get('active_chatbot_transfers', []);
                if (isset($activeTransfers[$transferId])) {
                    $activeTransfers[$transferId]['expires_at'] = $expiresAt->toIso8601String();
                    Cache::put('active_chatbot_transfers', $activeTransfers, now()->addHours(1));
                }
            }
        }

        // 10-Minute Timeout Expiry check (applies when at position 1 or if expired):
        if ($session['status'] === 'pending' && $now->greaterThanOrEqualTo($expiresAt)) {
            $session['status'] = 'expired';
            $session['messages'][] = [
                'sender'      => 'system',
                'sender_name' => 'CCA System',
                'text'        => "Live chat request expired: No administrator acknowledged within the 10-minute window.",
                'time'        => $now->format('g:i A'),
            ];

            Cache::put("chatbot_transfer_{$transferId}", $session, now()->addHours(1));

            // Update in active list
            $activeTransfers = Cache::get('active_chatbot_transfers', []);
            if (isset($activeTransfers[$transferId])) {
                $activeTransfers[$transferId]['status'] = 'expired';
                Cache::put('active_chatbot_transfers', $activeTransfers, now()->addHours(1));
            }
        }

        $remainingSeconds = max(0, $now->diffInSeconds($expiresAt, false));

        return response()->json(array_merge([
            'status'           => $session['status'],
            'transferId'       => $transferId,
            'adminName'        => $session['admin_name'] ?? null,
            'expiresAt'        => $session['expires_at'],
            'remainingSeconds' => $remainingSeconds,
            'messages'         => $session['messages'] ?? [],
        ], $queueMetrics))->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                          ->header('Pragma', 'no-cache')
                          ->header('Expires', '0');
    }

    /**
     * Cancel a pending transfer request from the client.
     */
    public function cancelTransfer(Request $request): \Illuminate\Http\JsonResponse
    {
        $transferId = (string) $request->input('transferId', '');
        $session = Cache::get("chatbot_transfer_{$transferId}");

        if ($session && !$this->authorizeTransferSession($request, $session)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized access to this live chat session.'], 403);
        }

        if ($session && $session['status'] === 'pending') {
            $session['status'] = 'cancelled';
            Cache::put("chatbot_transfer_{$transferId}", $session, now()->addHours(1));

            $activeTransfers = Cache::get('active_chatbot_transfers', []);
            if (isset($activeTransfers[$transferId])) {
                $activeTransfers[$transferId]['status'] = 'cancelled';
                Cache::put('active_chatbot_transfers', $activeTransfers, now()->addHours(1));
            }
        }

        return response()->json(['success' => true]);
    }

    /**
     * Send a live message from user to admin.
     */
    public function sendTransferMessage(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'transferId' => 'required|string',
            'message'    => 'required|string|max:1500',
        ]);

        $session = Cache::get("chatbot_transfer_{$validated['transferId']}");
        if (!$session) {
            return response()->json(['success' => false, 'message' => 'Session not found.'], 404);
        }

        if (!$this->authorizeTransferSession($request, $session)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized access to this live chat session.'], 403);
        }

        if ($session['status'] !== 'acknowledged') {
            return response()->json(['success' => false, 'message' => 'Chat is not currently active with an administrator.'], 400);
        }

        $msgObj = [
            'sender'      => 'user',
            'sender_name' => $session['name'],
            'text'        => $validated['message'],
            'time'        => now()->format('g:i A'),
        ];

        $session['messages'][] = $msgObj;
        Cache::put("chatbot_transfer_{$validated['transferId']}", $session, now()->addHours(1));

        return response()->json([
            'success'  => true,
            'messages' => $session['messages'],
        ]);
    }
}

