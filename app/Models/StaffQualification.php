<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffQualification extends Model
{
    protected $fillable = ['staff_id', 'qualification', 'course', 'institution', 'year_obtained', 'grade'];
}
