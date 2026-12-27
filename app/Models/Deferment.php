<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deferment extends Model
{
    protected $fillable = ['student_id', 'session_id', 'sessions', 'reason', 'status', 'source', 'decided_by', 'decided_at', 'comment'];

    protected $casts = ['decided_at' => 'datetime'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'decided_by');
    }
}
