<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseRegistrationLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['student_id', 'course_id', 'session_id', 'action', 'window', 'staff_id'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
