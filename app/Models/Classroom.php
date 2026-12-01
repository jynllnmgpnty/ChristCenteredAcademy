<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Classroom extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_number',
        'building',
        'grade_level',
        'is_shared',
        'capacity',
        'status',
        'notes',
    ];

    protected $casts = [
        'capacity'  => 'integer',
        'is_shared' => 'boolean',
    ];

    /**
     * Scope for currently active classrooms.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for shared / multi-class venues (e.g. Canteen, Ground Floor, Covered Court).
     */
    public function scopeShared($query)
    {
        return $query->where('is_shared', true);
    }

    /**
     * Scope for exclusive single-class rooms (e.g. Room 101, Room 201).
     */
    public function scopeExclusive($query)
    {
        return $query->where('is_shared', false);
    }

    /**
     * Scope for classrooms allocated to a specific grade level.
     */
    public function scopeForGrade($query, string $gradeLevel)
    {
        return $query->where('grade_level', $gradeLevel);
    }
}
