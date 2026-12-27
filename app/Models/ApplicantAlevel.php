<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One A-level (or IJMB, JUPEB...) subject result, grouped by sitting like O'level results. */
class ApplicantAlevel extends Model
{
    public const EXAMS = ['GCE A-Level', 'Cambridge A-Level', 'IJMB', 'JUPEB', 'NABTEB A-Level', 'Other'];

    public const GRADES = ['A', 'B', 'C', 'D', 'E', 'F'];

    protected $fillable = ['applicant_id', 'sitting', 'exam_type', 'exam_year', 'exam_number', 'subject', 'grade'];

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }
}
