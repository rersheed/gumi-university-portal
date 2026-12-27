<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A director, ICT assistant or bursary officer posted to a college, school, institution or directorate. */
class UnitAssignment extends Model
{
    public const DUTIES = [
        'director' => 'Director',
        'ict' => 'ICT assistant',
        'bursary' => 'Bursary',
    ];

    public $timestamps = false;

    protected $fillable = ['admission_school_id', 'staff_id', 'duty'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(AdmissionSchool::class, 'admission_school_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }
}
