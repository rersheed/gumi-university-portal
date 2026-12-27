<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hostel extends Model
{
    protected $attributes = ['is_active' => true, 'price' => 0];

    protected $fillable = ['name', 'gender', 'campus', 'price', 'is_active'];

    protected $casts = ['price' => 'float', 'is_active' => 'boolean'];

    public function rooms(): HasMany
    {
        return $this->hasMany(HostelRoom::class)->orderBy('block')->orderBy('room_no');
    }
}
