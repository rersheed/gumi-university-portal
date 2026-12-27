<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicantDocument extends Model
{
    protected $fillable = ['applicant_id', 'type', 'path', 'original_name'];
}
