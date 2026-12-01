<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarEvent extends Model
{
    protected $fillable = [
        'title',
        'school_year_id',
        'description',
        'start_date',
        'end_date',
        'type',
        'is_no_class',
        'school_days_count',
    ];

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_no_class' => 'boolean',
        'school_days_count' => 'integer',
    ];

    /**
     * Scope to filter holidays.
     */
    public function scopeHolidays($query)
    {
        return $query->where('type', 'holiday');
    }

    /**
     * Scope to filter exams.
     */
    public function scopeExams($query)
    {
        return $query->where('type', 'exam');
    }

    /**
     * Scope to filter Inset teacher days.
     */
    public function scopeInsets($query)
    {
        return $query->where('type', 'inset');
    }

    /**
     * Helper to get duration display.
     */
    public function getFormattedDateRangeAttribute(): string
    {
        if (!$this->end_date || $this->start_date->equalTo($this->end_date)) {
            return $this->start_date->format('M d, Y');
        }
        
        if ($this->start_date->format('M Y') === $this->end_date->format('M Y')) {
            return $this->start_date->format('M d') . ' - ' . $this->end_date->format('d, Y');
        }

        return $this->start_date->format('M d, Y') . ' - ' . $this->end_date->format('M d, Y');
    }
}
