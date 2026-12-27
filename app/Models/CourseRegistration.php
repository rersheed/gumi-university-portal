<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CourseRegistration extends Model
{
    protected $fillable = ['student_id', 'course_id', 'session_id', 'semester', 'level', 'is_carryover'];

    protected $casts = ['is_carryover' => 'boolean'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }

    public function result(): HasOne
    {
        return $this->hasOne(Result::class);
    }
}
