<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentType extends Model
{
    protected $fillable = [
        'name',
        'description',
        'processing_days',
        'daily_capacity',
        'workload_adjustment_enabled',
        'fee_amount',
        'is_active',
    ];

    protected $casts = [
        'processing_days' => 'integer',
        'daily_capacity' => 'integer',
        'workload_adjustment_enabled' => 'boolean',
        'fee_amount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function documentRequests(): HasMany
    {
        return $this->hasMany(DocumentRequest::class);
    }

    /**
     * Check if this document type is an official Report Card (SF9 / Form 138).
     */
    public function isReportCard(): bool
    {
        $name = strtolower($this->name ?? '');
        $desc = strtolower($this->description ?? '');

        return str_contains($name, 'report card')
            || str_contains($name, 'form 138')
            || str_contains($name, '138')
            || str_contains($name, 'sf9')
            || str_contains($name, 'sf-9')
            || str_contains($desc, 'report card')
            || str_contains($desc, 'form 138');
    }
}
