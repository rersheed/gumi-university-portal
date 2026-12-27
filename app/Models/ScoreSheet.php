<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScoreSheet extends Model
{
    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'submitted' => 'Awaiting Head of Department',
        'hod_approved' => 'Awaiting Dean',
        'dean_approved' => 'Awaiting publication',
        'published' => 'Published',
        'returned' => 'Returned for correction',
    ];

    protected $fillable = [
        'course_id', 'session_id', 'semester', 'status', 'uploaded_by', 'submitted_at',
        'hod_approved_by', 'hod_approved_at', 'dean_approved_by', 'dean_approved_at',
        'published_by', 'published_at', 'return_comment',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'hod_approved_at' => 'datetime',
        'dean_approved_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    protected $appends = ['status_label'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'uploaded_by');
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'returned'], true);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
