<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeScale extends Model
{
    public $timestamps = false;

    protected $fillable = ['grade', 'min_score', 'max_score', 'point', 'remark'];
}
