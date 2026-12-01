<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class CashierClosing extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_DISCREPANT = 'discrepant';

    protected $fillable = [
        'cashier_id',
        'school_year_id',
        'closing_date',
        'opening_float',
        'gross_collections',
        'cash_collections',
        'gcash_collections',
        'bank_collections',
        'check_collections',
        'actual_cash_counted',
        'cash_variance',
        'status',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected $casts = [
        'closing_date'        => 'date',
        'opening_float'       => 'decimal:2',
        'gross_collections'   => 'decimal:2',
        'cash_collections'    => 'decimal:2',
        'gcash_collections'   => 'decimal:2',
        'bank_collections'    => 'decimal:2',
        'check_collections'   => 'decimal:2',
        'actual_cash_counted' => 'decimal:2',
        'cash_variance'       => 'decimal:2',
        'approved_at'         => 'datetime',
    ];

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function denominations(): HasMany
    {
        return $this->hasMany(CashierClosingDenomination::class);
    }

    public function scopeForCashier(Builder $query, int $cashierId): Builder
    {
        return $query->where('cashier_id', $cashierId);
    }

    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->where('closing_date', $date);
    }
}

