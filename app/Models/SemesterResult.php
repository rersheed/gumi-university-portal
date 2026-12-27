<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SemesterResult extends Model
{
    protected $fillable = [
        'student_id', 'session_id', 'semester', 'level', 'tcr', 'tce', 'tgp', 'gpa',
        'ctcr', 'ctce', 'ctgp', 'cgpa', 'remark', 'carryovers',
    ];

    protected $casts = ['gpa' => 'float', 'cgpa' => 'float', 'carryovers' => 'array'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }
}
