<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffPublication extends Model
{
    protected $fillable = ['staff_id', 'type', 'title', 'authors', 'venue', 'year', 'url'];
}
