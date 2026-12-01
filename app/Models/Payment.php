<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Payment extends Model
{
    public const STATUS_POSTED = 'posted';
    public const STATUS_PENDING_VERIFICATION = 'pending_verification';
    public const STATUS_VOIDED = 'voided';
    public const STATUS_REVERSED = 'reversed';

    public const CATEGORY_ASSESSED_FEE = 'assessed_fee';
    public const CATEGORY_OTHER_PAYMENT = 'other_payment';

    protected $fillable = [
        'student_id',
        'student_fee_id',
        'document_request_id',
        'payment_category',
        'amount',
        'payment_date',
        'payment_method',
        'or_number',
        'reference_number',
        'status',
        'voided_at',
        'voided_by',
        'void_reason',
        'remarks',
        'processed_by',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'payment_date' => 'date',
        'voided_at'    => 'datetime',
    ];

    protected static function booted(): void
    {
        static::deleted(function (Payment $payment) {
            $studentId = $payment->student_id;
            if ($studentId) {
                $fees = StudentFee::where('student_id', $studentId)->get();
                foreach ($fees as $fee) {
                    $fee->recalculateFromAllocations();
                }
            } elseif ($payment->student_fee_id) {
                $fee = StudentFee::find($payment->student_fee_id);
                $fee?->recalculateFromAllocations();
            }
            DocumentRequest::where('payment_id', $payment->id)
                ->when($payment->document_request_id, fn ($q) => $q->orWhere('id', $payment->document_request_id))
                ->update(['is_paid' => false, 'payment_id' => null]);
        });
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function studentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class);
    }

    public function documentRequest(): BelongsTo
    {
        return $this->belongsTo(DocumentRequest::class, 'document_request_id');
    }

    public function documentRequests(): HasMany
    {
        return $this->hasMany(DocumentRequest::class, 'payment_id');
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function voidedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function scopePosted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_POSTED);
    }

    public function scopeVoided(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_VOIDED, self::STATUS_REVERSED]);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING_VERIFICATION);
    }

    public function isPosted(): bool
    {
        return $this->status === self::STATUS_POSTED;
    }

    public function isVoided(): bool
    {
        return in_array($this->status, [self::STATUS_VOIDED, self::STATUS_REVERSED], true);
    }

    public function isPendingVerification(): bool
    {
        return $this->status === self::STATUS_PENDING_VERIFICATION;
    }
}
