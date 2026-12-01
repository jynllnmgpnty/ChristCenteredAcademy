<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Discount extends Model
{
    public const TYPE_PERCENTAGE = 'percentage';
    public const TYPE_FIXED = 'fixed_amount';

    protected $fillable = [
        'name',
        'code',
        'description',
        'type',
        'amount',
        'applies_to_category',
        'applicable_grade_level',
        'school_year_id',
        'is_combinable',
        'requires_approval',
        'is_active',
    ];

    protected $casts = [
        'amount'            => 'decimal:2',
        'is_combinable'     => 'boolean',
        'requires_approval' => 'boolean',
        'is_active'         => 'boolean',
    ];

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function studentDiscounts(): HasMany
    {
        return $this->hasMany(StudentDiscount::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForGrade(Builder $query, ?string $gradeLevel): Builder
    {
        return $query->where(function ($q) use ($gradeLevel) {
            $q->whereNull('applicable_grade_level')
              ->orWhere('applicable_grade_level', 'All')
              ->orWhere('applicable_grade_level', $gradeLevel);
        });
    }

    public function isPercentage(): bool
    {
        return $this->type === self::TYPE_PERCENTAGE;
    }

    public function isFixed(): bool
    {
        return $this->type === self::TYPE_FIXED;
    }

    /**
     * Get list of applied categories as array.
     */
    public function getCategoriesListAttribute(): array
    {
        if (empty($this->applies_to_category)) {
            return ['Total'];
        }
        return array_values(array_filter(array_map('trim', explode(',', $this->applies_to_category))));
    }

    /**
     * Compute discount amount given an eligible base amount.
     */
    public function computeAmount(float $baseAmount): float
    {
        if ($this->isPercentage()) {
            return round(($baseAmount * (float)$this->amount) / 100, 2);
        }

        return min($baseAmount, (float)$this->amount);
    }
}

