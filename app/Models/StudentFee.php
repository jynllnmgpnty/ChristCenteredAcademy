<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentFee extends Model
{
    protected $fillable = [
        'student_id',
        'fee_structure_id',
        'school_year_id',
        'total_amount',
        'amount_paid',
        'balance',
        'discount_amount',
        'discount_type',
        'discount_remarks',
        'adjustment_amount',
        'adjustment_remarks',
        'status',
        'due_date',
    ];

    protected $casts = [
        'total_amount'      => 'decimal:2',
        'amount_paid'       => 'decimal:2',
        'balance'           => 'decimal:2',
        'discount_amount'   => 'decimal:2',
        'adjustment_amount' => 'decimal:2',
        'due_date'          => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeStructure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class);
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    /**
     * Net assessed charge after discounts and adjustments
     */
    public function getNetAmountAttribute(): float
    {
        return max(0.00, round((float)$this->total_amount - (float)$this->discount_amount + (float)$this->adjustment_amount, 2));
    }

    /**
     * Authoritative recalculation of paid amount and remaining balance based on allocations
     */
    public function recalculateFromAllocations(): void
    {
        $paid = (float) $this->allocations()
            ->whereHas('payment', function ($q) {
                $q->where('status', 'posted');
            })
            ->sum('amount');

        $net = $this->net_amount;
        $balance = max(0.00, round($net - $paid, 2));

        $status = 'unpaid';
        if ($balance <= 0.00) {
            $status = 'paid';
        } elseif ($paid > 0.00) {
            $status = 'partial';
        }

        $this->update([
            'amount_paid' => $paid,
            'balance'     => $balance,
            'status'      => $status,
        ]);
    }
}
