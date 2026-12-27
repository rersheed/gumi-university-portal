<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgrammeCourse extends Model
{
    public $timestamps = false;

    public const STATUSES = ['C' => 'Compulsory', 'R' => 'Required', 'E' => 'Elective'];

    protected $fillable = ['programme_id', 'course_id', 'level', 'semester', 'status'];

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }
}
