<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScreeningReview extends Model
{
    protected $fillable = ['applicant_id', 'stage', 'decision', 'comment', 'staff_id'];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }
}
