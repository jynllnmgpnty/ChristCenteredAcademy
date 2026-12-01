<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\PaymentChannel;
use App\Models\Student;
use App\Services\Analytics\ML\DocumentRequestModelTrainer;
use App\Services\AuditLogger;
use App\Services\DocumentRequestPredictionService;
use App\Services\DocumentWorkingDayService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DocumentRequestController extends Controller
{
    protected DocumentRequestPredictionService $predictionService;
    protected DocumentWorkingDayService $workingDayService;
    protected DocumentRequestModelTrainer $modelTrainer;

    public function __construct(
        DocumentRequestPredictionService $predictionService,
        DocumentWorkingDayService $workingDayService,
        DocumentRequestModelTrainer $modelTrainer
    ) {
        $this->predictionService = $predictionService;
        $this->workingDayService = $workingDayService;
        $this->modelTrainer = $modelTrainer;
    }

    public function index(Request $request)
    {
        // ── 1. Calculate the 6 Overview Statistics ────────────────────────
        $totalCount = DocumentRequest::count();
        $pendingCount = DocumentRequest::where('status', 'pending')->count();
        $processingCount = DocumentRequest::where('status', 'processing')->count();
        $readyCount = DocumentRequest::where('status', 'ready')->count();
        $releasedCount = DocumentRequest::where('status', 'released')->count();

        $todayStr = now()->toDateString();

        // Delayed requests count
        $delayedCount = DocumentRequest::query()
            ->where(function ($q) use ($todayStr) {
                // Active and past effective claim date
                $q->whereIn('status', ['pending', 'processing'])
                    ->whereRaw('COALESCE(admin_claim_date, predicted_claim_date, appointment_date) < ?', [$todayStr]);
            })
            ->orWhere(function ($q) {
                // Completed but took longer than effective claim date
                $q->whereIn('status', ['ready', 'released'])
                    ->whereNotNull('ready_at')
                    ->whereRaw('date(ready_at) > COALESCE(admin_claim_date, predicted_claim_date, appointment_date)');
            })
            ->count();

        // ── 2. Filter & Search Query ──────────────────────────────────────
        $query = DocumentRequest::with(['student', 'documentType', 'processedBy', 'payment']);

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term) {
                $q->where('tracking_number', 'like', "%{$term}%")
                    ->orWhere('purpose', 'like', "%{$term}%")
                    ->orWhereHas('student', function ($sq) use ($term) {
                        $sq->where('first_name', 'like', "%{$term}%")
                            ->orWhere('last_name', 'like', "%{$term}%")
                            ->orWhere('student_number', 'like', "%{$term}%");
                    });
            });
        }

        if ($request->filled('document_type_id')) {
            $query->where('document_type_id', $request->document_type_id);
        }

        if ($request->filled('status')) {
            if ($request->status === 'delayed') {
                $query->where(function ($q) use ($todayStr) {
                    $q->where(function ($sub) use ($todayStr) {
                        $sub->whereIn('status', ['pending', 'processing'])
                            ->whereRaw('COALESCE(admin_claim_date, predicted_claim_date, appointment_date) < ?', [$todayStr]);
                    })->orWhere(function ($sub) {
                        $sub->whereIn('status', ['ready', 'released'])
                            ->whereNotNull('ready_at')
                            ->whereRaw('date(ready_at) > COALESCE(admin_claim_date, predicted_claim_date, appointment_date)');
                    });
                });
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $requests = $query->latest('id')->paginate(15)->withQueryString();

        // ── 3. Document Types, Payment Channels & Model Status ────────────
        $documentTypes = DocumentType::withCount('documentRequests')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();
        $paymentChannels = PaymentChannel::getChannelsMap();
        $mlMetadata = $this->modelTrainer->getMetadata();
        $isMlAvailable = $this->modelTrainer->isModelAvailable();

        // Completed records count across system
        $totalCompletedRecords = DocumentRequest::query()
            ->whereIn('status', ['ready', 'released'])
            ->whereNotNull('processing_started_at')
            ->whereNotNull('ready_at')
            ->count();

        return view('admin.documents.index', compact(
            'requests',
            'documentTypes',
            'paymentChannels',
            'totalCount',
            'pendingCount',
            'processingCount',
            'readyCount',
            'releasedCount',
            'delayedCount',
            'mlMetadata',
            'isMlAvailable',
            'totalCompletedRecords'
        ));
    }

    public function show(DocumentRequest $document)
    {
        $document->load(['student', 'documentType', 'processedBy', 'payment']);
        $paymentChannels = PaymentChannel::getChannelsMap();
        return view('admin.documents.show', compact('document', 'paymentChannels'));
    }

    public function edit(DocumentRequest $document)
    {
        $document->load(['student', 'documentType', 'payment']);
        $students = Student::orderBy('last_name')->get();
        $documentTypes = DocumentType::where('is_active', true)
            ->orWhere('id', $document->document_type_id)
            ->orderBy('name')
            ->get();
        $paymentChannels = PaymentChannel::getChannelsMap();
        return view('admin.documents.edit', compact('document', 'students', 'documentTypes', 'paymentChannels'));
    }

    public function update(Request $request, DocumentRequest $document)
    {
        // ── Quick Update from Index Page Table ────────────────────────────
        if (!$request->has('student_id')) {
            $validated = $request->validate([
                'status' => 'required|in:pending,processing,ready,released,rejected',
                'payment_method' => 'nullable|in:cash,gcash,bank_transfer',
                'admin_claim_date' => 'nullable|date',
                'prediction_override_reason' => 'nullable|string|max:500',
                'delay_reason' => 'nullable|string|max:500',
            ]);

            $now = now();
            $updates = [
                'status' => $validated['status'],
                'processed_by' => Auth::id(),
            ];

            if ($request->has('payment_method')) {
                $updates['payment_method'] = $validated['payment_method'] ?: null;
            }

            // Record immutable processing start timestamp upon first transition to processing
            if ($validated['status'] === 'processing' && empty($document->processing_started_at)) {
                $updates['processing_started_at'] = $now;
            }

            // Record ready timestamp upon moving to ready
            if ($validated['status'] === 'ready') {
                if (empty($document->processing_started_at)) {
                    $updates['processing_started_at'] = $now;
                }
                if (empty($document->ready_at)) {
                    $updates['ready_at'] = $now;
                }
            }

            // Record released timestamp
            if ($validated['status'] === 'released') {
                if (empty($document->processing_started_at)) {
                    $updates['processing_started_at'] = $now;
                }
                if (empty($document->ready_at)) {
                    $updates['ready_at'] = $now;
                }
                if (empty($document->released_at)) {
                    $updates['released_at'] = $now;
                }
            }

            // Admin claim date override
            if ($request->has('admin_claim_date')) {
                $newClaimDate = $validated['admin_claim_date'];
                $updates['admin_claim_date'] = $newClaimDate;

                if (!empty($newClaimDate) && $request->filled('prediction_override_reason')) {
                    $updates['prediction_override_reason'] = $request->input('prediction_override_reason');
                }
            }

            // Delay reason note
            if ($request->filled('delay_reason')) {
                $updates['delay_reason'] = $request->input('delay_reason');
            }

            $document->update($updates);
            $this->dispatchDocumentNotifications($document);

            AuditLogger::log('DOCUMENT_STATUS_UPDATED', "Document request #{$document->tracking_number} updated to status '{$validated['status']}' (Method: " . ($document->payment_method ?? 'unassigned') . ", Paid: " . ($document->is_paid ? 'Yes' : 'No') . ($document->admin_claim_date ? ', Claim Date: ' . $document->admin_claim_date->format('M d, Y') : '') . ").", [
                'document_id' => $document->id,
                'tracking_number' => $document->tracking_number,
                'status' => $validated['status'],
                'payment_method' => $document->payment_method,
                'is_paid' => (bool) $document->is_paid,
                'admin_claim_date' => $document->admin_claim_date?->format('Y-m-d'),
                'override_reason' => $updates['prediction_override_reason'] ?? null,
                'delay_reason' => $updates['delay_reason'] ?? null,
            ]);

            return redirect()->route('admin.documents.index')->with('success', 'Document request updated and notification dispatched.');
        }

        // ── Full Update from Edit Page ────────────────────────────────────
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'document_type_id' => 'required|exists:document_types,id',
            'purpose' => 'required|string|max:255',
            'quantity' => 'required|integer|min:1',
            'status' => 'required|in:pending,processing,ready,released,rejected',
            'payment_method' => 'nullable|in:cash,gcash,bank_transfer',
            'fee_amount' => 'required|numeric|min:0',
            'appointment_date' => 'nullable|date',
            'admin_claim_date' => 'nullable|date',
            'prediction_override_reason' => 'nullable|string|max:500',
            'delay_reason' => 'nullable|string|max:500',
            'remarks' => 'nullable|string',
        ]);

        if (array_key_exists('payment_method', $validated)) {
            $validated['payment_method'] = $validated['payment_method'] ?: null;
        }

        if ($document->is_paid && abs((float) $validated['fee_amount'] - (float) $document->fee_amount) > 0.009) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['fee_amount' => 'Cannot modify the fee amount because this document request has already been paid and receipted. Void the linked Official Receipt first if an adjustment is required.']);
        }

        $validated['processed_by'] = Auth::id();

        $now = now();
        if ($validated['status'] === 'processing' && empty($document->processing_started_at)) {
            $validated['processing_started_at'] = $now;
        }

        if ($validated['status'] === 'ready') {
            if (empty($document->processing_started_at)) {
                $validated['processing_started_at'] = $now;
            }
            if (empty($document->ready_at)) {
                $validated['ready_at'] = $now;
            }
        }

        if ($validated['status'] === 'released') {
            if (empty($document->processing_started_at)) {
                $validated['processing_started_at'] = $now;
            }
            if (empty($document->ready_at)) {
                $validated['ready_at'] = $now;
            }
            if (empty($document->released_at)) {
                $validated['released_at'] = $now;
            }
        }

        $document->update($validated);
        $this->dispatchDocumentNotifications($document);

        AuditLogger::log('DOCUMENT_REQUEST_EDITED', "Document request #{$document->tracking_number} updated with fee ₱" . number_format($validated['fee_amount'], 2) . " (Method: " . ($document->payment_method ?? 'unassigned') . ", Paid: " . ($document->is_paid ? 'Yes' : 'No') . ").", [
            'document_id' => $document->id,
            'tracking_number' => $document->tracking_number,
            'fee_amount' => $validated['fee_amount'],
            'payment_method' => $document->payment_method,
            'is_paid' => (bool) $document->is_paid,
            'status' => $validated['status'],
        ]);

        return redirect()->route('admin.documents.index')->with('success', 'Document request updated successfully and notification dispatched.');
    }

    /**
     * Create a new Document Type and sync across Parent, Student, Admin, Cashier, and Analytics modules.
     */
    public function storeDocumentType(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('document_types', 'name')],
            'description' => ['nullable', 'string', 'max:500'],
            'fee_amount' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'processing_days' => ['required', 'integer', 'min:1', 'max:60'],
            'daily_capacity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'workload_adjustment_enabled' => ['nullable', 'boolean'],
        ]);

        $feeAmount = round((float) $validated['fee_amount'], 2);

        $documentType = DocumentType::create([
            'name' => trim($validated['name']),
            'description' => !empty($validated['description']) ? trim($validated['description']) : null,
            'fee_amount' => $feeAmount,
            'processing_days' => (int) $validated['processing_days'],
            'daily_capacity' => $validated['daily_capacity'] ?? null,
            'workload_adjustment_enabled' => $request->has('workload_adjustment_enabled'),
            'is_active' => true,
        ]);

        AuditLogger::log('DOCUMENT_TYPE_CREATED', "Created new document type '{$documentType->name}' (Fee: ₱" . number_format($feeAmount, 2) . ", Base: {$documentType->processing_days} day(s), Capacity: " . ($documentType->daily_capacity ?? 'Unlimited') . ").", [
            'document_type_id' => $documentType->id,
            'name' => $documentType->name,
            'fee_amount' => $feeAmount,
            'processing_days' => $documentType->processing_days,
            'daily_capacity' => $documentType->daily_capacity,
            'workload_adjustment_enabled' => $documentType->workload_adjustment_enabled,
        ]);

        return redirect()->route('admin.documents.index')->with('success', "Document type '{$documentType->name}' (₱" . number_format($feeAmount, 2) . ") added and synchronized across Parent, Student, Cashier, and Analytics modules.");
    }

    /**
     * Update Document Type name, description, default fee, daily capacity, workload adjustment toggle, and active status.
     */
    public function updateDocumentType(Request $request, DocumentType $documentType)
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:120', Rule::unique('document_types', 'name')->ignore($documentType->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'processing_days' => 'required|integer|min:1|max:60',
            'daily_capacity' => 'nullable|integer|min:1|max:100',
            'workload_adjustment_enabled' => 'nullable|boolean',
            'fee_amount' => 'required|numeric|min:0|max:99999.99',
            'is_active' => 'nullable|boolean',
        ]);

        $oldName = $documentType->name;
        $oldFee = round((float) $documentType->fee_amount, 2);
        $newFee = round((float) $validated['fee_amount'], 2);

        $updates = [
            'processing_days' => (int) $validated['processing_days'],
            'daily_capacity' => $validated['daily_capacity'] ?? null,
            'workload_adjustment_enabled' => $request->has('workload_adjustment_enabled'),
            'fee_amount' => $newFee,
        ];

        if ($request->filled('name')) {
            $updates['name'] = trim($validated['name']);
        }

        if ($request->exists('description')) {
            $updates['description'] = !empty($validated['description']) ? trim($validated['description']) : null;
        }

        if ($request->has('is_active_present')) {
            $updates['is_active'] = $request->boolean('is_active');
        } elseif ($request->has('is_active')) {
            $updates['is_active'] = $request->boolean('is_active');
        }

        $documentType->update($updates);

        AuditLogger::log('DOCUMENT_TYPE_UPDATED', "Document type '{$documentType->name}' updated: Fee ₱" . number_format($oldFee, 2) . " -> ₱" . number_format($newFee, 2) . ", Capacity " . ($documentType->daily_capacity ?? 'Unlimited') . " req/day, Base {$documentType->processing_days} day(s), Active: " . ($documentType->is_active ? 'Yes' : 'No') . ".", [
            'document_type_id' => $documentType->id,
            'old_name' => $oldName,
            'new_name' => $documentType->name,
            'old_fee_amount' => $oldFee,
            'new_fee_amount' => $newFee,
            'processing_days' => $documentType->processing_days,
            'daily_capacity' => $documentType->daily_capacity,
            'workload_adjustment_enabled' => $documentType->workload_adjustment_enabled,
            'is_active' => (bool) $documentType->is_active,
        ]);

        return redirect()->route('admin.documents.index')->with('success', "Settings for '{$documentType->name}' updated (Default Fee: ₱" . number_format($newFee, 2) . ", Base: {$documentType->processing_days} day(s)). New requests will inherit this fee.");
    }

    /**
     * Delete an unused Document Type or safely archive/retire an in-use Document Type to preserve historical requests and receipts.
     */
    public function destroyDocumentType(DocumentType $documentType)
    {
        $name = $documentType->name;
        $requestCount = $documentType->documentRequests()->count();

        if ($requestCount > 0) {
            $documentType->update(['is_active' => false]);

            AuditLogger::log('DOCUMENT_TYPE_ARCHIVED', "Document type '{$name}' archived (deactivated) instead of hard-deleted because {$requestCount} historical document request(s) reference it.", [
                'document_type_id' => $documentType->id,
                'name' => $name,
                'linked_requests_count' => $requestCount,
            ]);

            return redirect()->route('admin.documents.index')->with('success', "Document type '{$name}' has {$requestCount} historical request(s) and was archived (hidden from Parent & Student portals) to preserve official records and receipts.");
        }

        $id = $documentType->id;
        $documentType->delete();

        AuditLogger::log('DOCUMENT_TYPE_DELETED', "Unused document type '{$name}' permanently deleted.", [
            'document_type_id' => $id,
            'name' => $name,
        ]);

        return redirect()->route('admin.documents.index')->with('success', "Document type '{$name}' has been permanently deleted and removed from all portals.");
    }

    /**
     * Retrain the Rubix ML document processing duration regressor.
     */
    public function retrainRubixModel()
    {
        try {
            $metadata = $this->modelTrainer->train();

            AuditLogger::log('RUBIX_ML_DOCUMENT_MODEL_TRAINED', "Rubix ML document request prediction model trained: version {$metadata['version']}, MAE: ±{$metadata['mae']} days.", $metadata);

            return redirect()->route('admin.documents.index')->with('success', "Rubix ML model version {$metadata['version']} successfully trained and activated! (MAE: ±{$metadata['mae']} days, Validation Accuracy: {$metadata['accuracy_rate']}%).");
        } catch (\Throwable $e) {
            return redirect()->route('admin.documents.index')->with('error', "Could not train Rubix ML model: " . $e->getMessage());
        }
    }

    /**
     * Dispatch System Notification and Gmail SMTP alert upon status change.
     */
    private function dispatchDocumentNotifications(DocumentRequest $document): void
    {
        $document->load(['student.user', 'student.parents', 'documentType']);
        $student = $document->student;
        if (!$student) return;

        $studentName = "{$student->first_name} {$student->last_name}";
        $docName = $document->documentType->name ?? 'Official Record';
        $statusLabel = ucfirst($document->status);

        // 1. Notify Student via System Notification
        if ($student->user) {
            \App\Services\NotificationService::send(
                $student->user,
                "Document Update: {$docName} ({$statusLabel})",
                "Your request (Tracking #{$document->tracking_number}) status is now {$statusLabel}.",
                category: 'document',
                priority: $document->status === 'ready' ? 'high' : 'normal',
                actionUrl: route('student.dashboard', [], false),
                senderName: 'CCA Registrar Office',
                icon: 'file-text'
            );
        }

        // 2. Resolve Parent Gmail from SIS
        $parentEmail = null;
        $parentName = 'Parent / Guardian';
        $linkedParent = $student->parents()->first();
        if ($linkedParent && !empty($linkedParent->email)) {
            $parentEmail = $linkedParent->email;
            $parentName = $linkedParent->full_name;
        } elseif (!empty($student->guardian_email)) {
            $parentEmail = $student->guardian_email;
            $parentName = $student->guardian_name ?: 'Parent / Guardian';
        } elseif (!empty($student->father_profile['email'])) {
            $parentEmail = $student->father_profile['email'];
            $parentName = $student->father_profile['name'] ?? 'Parent / Guardian';
        } elseif (!empty($student->mother_profile['email'])) {
            $parentEmail = $student->mother_profile['email'];
            $parentName = $student->mother_profile['name'] ?? 'Parent / Guardian';
        }

        // 3. Notify Parent User in System
        if ($linkedParent?->user) {
            \App\Services\NotificationService::send(
                $linkedParent->user,
                "Document Request: {$docName} for {$studentName}",
                "Document request (Tracking #{$document->tracking_number}) has been updated to {$statusLabel}.",
                category: 'document',
                priority: $document->status === 'ready' ? 'high' : 'normal',
                actionUrl: route('parent.documents.index', [], false),
                senderName: 'CCA Registrar Office',
                icon: 'file-text'
            );
        }

        // 4. Send Gmail SMTP Notification
        $targetEmail = $parentEmail ?: $student->user?->email;
        if ($targetEmail) {
            try {
                \Illuminate\Support\Facades\Mail::to($targetEmail)->send(
                    new \App\Mail\DocumentStatusMail(
                        $document,
                        $parentName,
                        $studentName
                    )
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Document status email dispatch error: " . $e->getMessage());
            }
        }
    }

    /**
     * Update payment channel settings (Cash, GCash, Bank Transfer) including private QR uploads.
     */
    public function updatePaymentChannels(Request $request)
    {
        $validated = $request->validate([
            'channels' => 'required|array',
            'channels.*.account_name' => 'nullable|string|max:150',
            'channels.*.account_number' => 'nullable|string|max:100',
            'channels.*.bank_name' => 'nullable|string|max:150',
            'channels.*.instructions' => 'nullable|string|max:1000',
            'channels.*.is_active' => 'nullable|boolean',
            'channels.*.remove_qr' => 'nullable|boolean',
            'channels.*.qr_image' => 'nullable|file|mimes:png,jpg,jpeg,webp|max:2048',
        ]);

        $defaults = [
            'cash' => 'Cash / School Cashier',
            'gcash' => 'GCash E-Wallet',
            'bank_transfer' => 'Bank Transfer / Deposit',
        ];

        foreach ($defaults as $code => $defaultLabel) {
            if (!isset($validated['channels'][$code])) {
                continue;
            }

            $input = $validated['channels'][$code];
            $channel = PaymentChannel::firstOrNew(['code' => $code]);
            if (!$channel->exists) {
                $channel->label = $defaultLabel;
            }

            $channel->account_name = $input['account_name'] ?? null;
            $channel->account_number = $input['account_number'] ?? null;
            $channel->bank_name = $input['bank_name'] ?? null;
            $channel->instructions = $input['instructions'] ?? null;
            $channel->is_active = !empty($input['is_active']);

            if (!empty($input['remove_qr']) && $channel->qr_image_path) {
                if (Storage::disk('local')->exists($channel->qr_image_path)) {
                    Storage::disk('local')->delete($channel->qr_image_path);
                }
                $channel->qr_image_path = null;
            }

            if ($request->hasFile("channels.{$code}.qr_image")) {
                $file = $request->file("channels.{$code}.qr_image");
                if ($channel->qr_image_path && Storage::disk('local')->exists($channel->qr_image_path)) {
                    Storage::disk('local')->delete($channel->qr_image_path);
                }
                $channel->qr_image_path = $file->store('payment-channels', 'local');
            }

            $channel->save();
        }

        PaymentChannel::flushCache();

        AuditLogger::log('PAYMENT_CHANNELS_UPDATED', 'Document payment channel settings (Cash / GCash / Bank Transfer) were updated.');

        return redirect()->route('admin.documents.index')->with('success', 'Payment channel instructions and QR codes updated.');
    }

    /**
     * Serve private QR code images to authenticated users (Admin & Parent portals).
     */
    public function serveChannelQr(string $code)
    {
        $channel = PaymentChannel::where('code', $code)->firstOrFail();

        if (!$channel->qr_image_path || !Storage::disk('local')->exists($channel->qr_image_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($channel->qr_image_path, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function destroy(DocumentRequest $document)
    {
        $document->delete();
        return redirect()->route('admin.documents.index')->with('success', 'Document request deleted successfully.');
    }
}
