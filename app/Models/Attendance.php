<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'teacher_id',
        'attendance_date',
        'status',
        'remarks',
    ];

    protected $casts = [
        'attendance_date' => 'date',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'present' => 'Present',
            'late'    => 'Late / Tardy',
            'absent'  => 'Absent',
            'excused' => 'Excused',
            default   => ucfirst($this->status),
        };
    }

    public function getStatusBadgeColorAttribute(): array
    {
        return match($this->status) {
            'present' => ['bg' => '#ecfdf5', 'text' => '#065f46', 'border' => '#a7f3d0'],
            'late'    => ['bg' => '#fffbeb', 'text' => '#92400e', 'border' => '#fde68a'],
            'absent'  => ['bg' => '#fef2f2', 'text' => '#991b1b', 'border' => '#fecaca'],
            'excused' => ['bg' => '#f5f3ff', 'text' => '#5b21b6', 'border' => '#ddd6fe'],
            default   => ['bg' => '#f1f5f9', 'text' => '#334155', 'border' => '#cbd5e1'],
        };
    }
}
