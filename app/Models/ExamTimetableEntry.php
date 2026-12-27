<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamTimetableEntry extends Model
{
    protected $table = 'exam_timetable';

    protected $attributes = ['mode' => 'CBT'];

    protected $fillable = ['session_id', 'semester', 'course_id', 'exam_date', 'starts_at', 'ends_at', 'venue', 'mode'];

    protected $casts = ['exam_date' => 'date:Y-m-d'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
