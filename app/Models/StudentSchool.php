<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentSchool extends Model
{
    protected $fillable = ['student_id', 'name', 'qualification', 'from_year', 'to_year'];
}
