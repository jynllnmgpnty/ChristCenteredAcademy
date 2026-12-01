<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class FeeStructure extends Model
{
    protected $fillable = [
        'name',
        'grade_level',
        'school_year_id',
        'amount',
        'fee_type',
        'description',
        'is_active',
        'retired_at',
    ];

    protected $casts = [
        'amount'     => 'decimal:2',
        'is_active'  => 'boolean',
        'retired_at' => 'datetime',
    ];

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function studentFees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereNull('retired_at');
    }

    public function scopeForSchoolYear(Builder $query, int $schoolYearId): Builder
    {
        return $query->where('school_year_id', $schoolYearId);
    }

    public function isRetired(): bool
    {
        return !$this->is_active || $this->retired_at !== null;
    }

    public function hasPayments(): bool
    {
        return $this->studentFees()->where(function ($q) {
            $q->where('amount_paid', '>', 0)
              ->orWhereHas('allocations')
              ->orWhereHas('payments');
        })->exists();
    }

    public function retire(): bool
    {
        return $this->update([
            'is_active'  => false,
            'retired_at' => now(),
        ]);
    }

    public function restore(): bool
    {
        return $this->update([
            'is_active'  => true,
            'retired_at' => null,
        ]);
    }
}
