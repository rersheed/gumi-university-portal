<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeItem extends Model
{
    protected $fillable = ['name', 'code', 'purpose'];

    public function schedules(): HasMany
    {
        return $this->hasMany(FeeSchedule::class);
    }
}
