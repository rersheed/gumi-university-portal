<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarEvent extends Model
{
    public const CATEGORIES = ['academic' => 'Academic', 'registration' => 'Registration', 'exams' => 'Examinations', 'holiday' => 'Holiday', 'admissions' => 'Admissions (shown on the public pages)', 'other' => 'Other'];

    protected $fillable = ['session_id', 'title', 'starts_on', 'ends_on', 'category'];

    protected $casts = ['starts_on' => 'date:Y-m-d', 'ends_on' => 'date:Y-m-d'];
}
