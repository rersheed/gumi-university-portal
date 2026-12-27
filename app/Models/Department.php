<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $fillable = ['faculty_id', 'public_email', 'name', 'code'];

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function programmes(): HasMany
    {
        return $this->hasMany(Programme::class)->orderBy('name');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class)->orderBy('code');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class);
    }
}
