<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicantOlevel extends Model
{
    public $timestamps = false;

    public const SUBJECTS = [
        'English Language', 'Mathematics', 'Biology', 'Chemistry', 'Physics', 'Agricultural Science',
        'Economics', 'Government', 'Literature in English', 'Geography', 'Commerce',
        'Financial Accounting', 'Christian Religious Studies', 'Islamic Studies', 'Hausa',
        'Further Mathematics', 'Civic Education', 'Computer Studies', 'Technical Drawing',
        'Data Processing', 'History', 'French', 'Arabic', 'Fine Arts',
    ];

    public const GRADES = ['A1', 'B2', 'B3', 'C4', 'C5', 'C6', 'D7', 'E8', 'F9'];

    protected $fillable = ['applicant_id', 'sitting', 'exam_type', 'exam_year', 'exam_number', 'centre_name', 'centre_number', 'subject', 'grade'];
}
