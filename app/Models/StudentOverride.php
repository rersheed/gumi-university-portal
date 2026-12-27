<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A one-student exception: allowed to pay fees, or the portal opened for registration until a date. */
class StudentOverride extends Model
{
    public const TYPES = [
        'fees' => 'Allowed to pay school fees',
        'registration' => 'Course registration opened',
    ];

    protected $fillable = ['student_id', 'session_id', 'type', 'expires_at', 'note', 'granted_by'];

    protected $casts = ['expires_at' => 'datetime'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }

    public function granter(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'granted_by');
    }
}
