<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Result extends Model
{
    protected $fillable = [
        'score_sheet_id', 'course_registration_id', 'student_id', 'course_id', 'session_id',
        'semester', 'units', 'ca', 'exam', 'total', 'grade', 'point',
    ];

    protected $casts = ['ca' => 'float', 'exam' => 'float', 'total' => 'float'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function scoreSheet(): BelongsTo
    {
        return $this->belongsTo(ScoreSheet::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }
}
