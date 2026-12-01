<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class StudentInstallment extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PAID = 'paid';
    public const STATUS_OVERDUE = 'overdue';

    protected $fillable = [
        'student_id',
        'school_year_id',
        'installment_number',
        'title',
        'due_date',
        'expected_amount',
        'amount_paid',
        'balance',
        'status',
        'remarks',
    ];

    protected $casts = [
        'installment_number' => 'integer',
        'due_date'           => 'date',
        'expected_amount'    => 'decimal:2',
        'amount_paid'        => 'decimal:2',
        'balance'            => 'decimal:2',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_PARTIAL]);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_OVERDUE)
            ->orWhere(function ($q) {
                $q->whereIn('status', [self::STATUS_PENDING, self::STATUS_PARTIAL])
                  ->where('due_date', '<', now()->toDateString());
            });
    }
}

