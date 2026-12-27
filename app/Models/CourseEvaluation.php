<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Anonymous to lecturers: staff only ever see averages and comments per course, never who wrote them. */
class CourseEvaluation extends Model
{
    public const QUESTIONS = [
        'clarity' => 'The lecturer explained the course content clearly',
        'punctuality' => 'Lectures started on time and held as scheduled',
        'coverage' => 'The course outline was fully covered',
        'materials' => 'Notes, texts and other materials were useful',
        'assessment' => 'Tests and assignments were fair and returned on time',
        'availability' => 'The lecturer was available for questions',
    ];

    protected $fillable = ['course_registration_id', 'course_id', 'session_id', 'ratings', 'comment'];

    protected $casts = ['ratings' => 'array'];

    public function course(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
