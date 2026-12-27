<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A referee named on an application (when the level's form asks for referees). */
class ApplicantReferee extends Model
{
    protected $fillable = ['applicant_id', 'position', 'name', 'occupation', 'organisation', 'email', 'phone', 'relationship'];

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }
}
