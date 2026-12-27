<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentProfile extends Model
{
    protected $primaryKey = 'student_id';

    public $incrementing = false;

    protected $fillable = [
        'student_id', 'religion', 'marital_status', 'contact_address', 'permanent_address',
        'nok_name', 'nok_relationship', 'nok_phone', 'nok_address',
        'sponsor_name', 'sponsor_relationship', 'sponsor_phone',
    ];
}
