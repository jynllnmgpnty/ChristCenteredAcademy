<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnrollmentHistory extends Model
{
    public const SOURCE_LEGACY_IMPORT = 'legacy_import';
    public const SOURCE_MANUAL_LEGACY = 'manual_legacy';
    public const SOURCE_SYSTEM_ARCHIVED = 'system_archived';

    protected $fillable = [
        'school_year',
        'grade_level',
        'enrolled_count',
        'new_enrollees',
        'retained_count',
        'transfer_in_count',
        'transfer_out_count',
        'dropped_count',
        'graduated_count',
        'section_count',
        'room_count',
        'source_type',
        'archived_at',
        'archived_by',
    ];

    protected $casts = [
        'enrolled_count' => 'integer',
        'new_enrollees' => 'integer',
        'retained_count' => 'integer',
        'transfer_in_count' => 'integer',
        'transfer_out_count' => 'integer',
        'dropped_count' => 'integer',
        'graduated_count' => 'integer',
        'section_count' => 'integer',
        'room_count' => 'integer',
        'archived_at' => 'datetime',
    ];

    protected $attributes = [
        'new_enrollees' => 0,
        'retained_count' => 0,
        'transfer_in_count' => 0,
        'transfer_out_count' => 0,
        'dropped_count' => 0,
        'graduated_count' => 0,
        'section_count' => 0,
        'room_count' => 0,
    ];

    protected static function booted(): void
    {
        static::saving(function (EnrollmentHistory $history) {
            $countFields = [
                'new_enrollees',
                'retained_count',
                'transfer_in_count',
                'transfer_out_count',
                'dropped_count',
                'graduated_count',
                'section_count',
                'room_count',
            ];

            foreach ($countFields as $field) {
                if ($history->{$field} === null) {
                    $history->{$field} = 0;
                }
            }
        });
    }

    public function isSystemArchived(): bool
    {
        return $this->source_type === self::SOURCE_SYSTEM_ARCHIVED;
    }

    public function isLegacy(): bool
    {
        return in_array($this->source_type, [self::SOURCE_LEGACY_IMPORT, self::SOURCE_MANUAL_LEGACY], true);
    }
}
