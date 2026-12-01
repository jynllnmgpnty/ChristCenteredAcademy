<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DocumentRequest extends Model
{
    protected $fillable = [
        'tracking_number',
        'student_id',
        'document_type_id',
        'purpose',
        'quantity',
        'status',
        'fee_amount',
        'appointment_date',
        'appointment_time',
        'admin_claim_date',
        'predicted_processing_days',
        'predicted_claim_date',
        'prediction_method',
        'prediction_generated_at',
        'prediction_override_reason',
        'delay_reason',
        'is_paid',
        'payment_method',
        'payment_id',
        'parent_payment_reference',
        'remarks',
        'processed_by',
        'processed_at',
        'processing_started_at',
        'ready_at',
        'released_at',
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'admin_claim_date' => 'date',
        'predicted_claim_date' => 'date',
        'predicted_processing_days' => 'float',
        'is_paid' => 'boolean',
        'processed_at' => 'datetime',
        'processing_started_at' => 'datetime',
        'ready_at' => 'datetime',
        'released_at' => 'datetime',
        'prediction_generated_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (DocumentRequest $request) {
            if (empty($request->payment_method)) {
                $request->payment_method = 'cash';
            }

            if (empty($request->tracking_number)) {
                $year = date('Y');
                // Format: DOC-YYYY-XXXXX
                $maxId = static::max('id') ?? 0;
                $sequence = $maxId + 1;
                $candidate = sprintf('DOC-%s-%05d', $year, $sequence);
                while (static::where('tracking_number', $candidate)->exists()) {
                    $sequence++;
                    $candidate = sprintf('DOC-%s-%05d', $year, $sequence);
                }
                $request->tracking_number = $candidate;
            }
        });
    }

    public function getEffectiveClaimDateAttribute(): ?Carbon
    {
        return $this->admin_claim_date ?? $this->predicted_claim_date ?? $this->appointment_date;
    }

    public function isDelayed(): bool
    {
        $targetDate = $this->effective_claim_date;
        if (!$targetDate) {
            return false;
        }

        // If completed/ready, compare ready_at date to targetDate
        if ($this->ready_at) {
            return Carbon::parse($this->ready_at)->startOfDay()->isAfter($targetDate->copy()->endOfDay());
        }

        // If already released without ready_at recorded, check released_at
        if ($this->released_at) {
            return Carbon::parse($this->released_at)->startOfDay()->isAfter($targetDate->copy()->endOfDay());
        }

        // If still active (pending / processing), check if current date is past target
        if (in_array($this->status, ['pending', 'processing'])) {
            return now()->startOfDay()->isAfter($targetDate->copy()->endOfDay());
        }

        return false;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    /**
     * Determine whether this document request is eligible for official printing.
     * Fee-bearing requests must be settled via Payment Transactions before printing.
     */
    public function isPrintable(): bool
    {
        $isSettled = $this->is_paid || (float) $this->fee_amount <= 0.0;
        $isStatusReady = in_array($this->status, ['processing', 'ready', 'released'], true);

        return $isSettled && $isStatusReady;
    }
}
