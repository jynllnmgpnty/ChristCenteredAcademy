<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AssignmentSubmission extends Model
{
    protected $fillable = [
        'assignment_id',
        'student_id',
        'submission_text',
        'submission_file',
        'file_name',
        'file_type',
        'file_size',
        'submitted_at',
        'grade',
        'feedback',
        'status',
        'status_updated_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'status_updated_at' => 'datetime',
        'grade' => 'float',
        'file_size' => 'integer',
    ];

    /**
     * Get the assignment this submission belongs to.
     */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    /**
     * Get the student who made this submission.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function isAccomplished(): bool
    {
        return in_array($this->status, ['done', 'submitted', 'late', 'graded']);
    }

    public function isMissing(): bool
    {
        return $this->status === 'missing';
    }

    /**
     * Get the secure URL for downloading the uploaded submission file.
     */
    public function getFileUrlAttribute(): ?string
    {
        if (!$this->submission_file) {
            return null;
        }
        if (str_starts_with($this->submission_file, 'http://') || str_starts_with($this->submission_file, 'https://')) {
            return $this->submission_file;
        }
        return route('assignments.submission.download', $this->id);
    }

    /**
     * Get the file extension from file_type or file_name.
     */
    public function getFileExtensionAttribute(): ?string
    {
        if ($this->file_type) {
            return strtolower($this->file_type);
        }
        if ($this->file_name) {
            return strtolower(pathinfo($this->file_name, PATHINFO_EXTENSION));
        }
        return null;
    }

    /**
     * Check if the submitted file is an image.
     */
    public function getIsImageAttribute(): bool
    {
        return in_array($this->file_extension, ['jpg', 'jpeg', 'png', 'webp']);
    }

    /**
     * Check if the submitted file is a PDF.
     */
    public function getIsPdfAttribute(): bool
    {
        return $this->file_extension === 'pdf';
    }

    /**
     * Check if the submitted file is a Word document.
     */
    public function getIsDocAttribute(): bool
    {
        return in_array($this->file_extension, ['doc', 'docx']);
    }

    /**
     * Get the human-readable formatted file size.
     */
    public function getFormattedFileSizeAttribute(): string
    {
        $bytes = $this->file_size ?? 0;
        if ($bytes === 0) return '0 B';

        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 1) . ' ' . $units[$i];
    }

    /**
     * Check if the student has attached a file.
     */
    public function getHasFileAttribute(): bool
    {
        return !empty($this->submission_file);
    }
}
