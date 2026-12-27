<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = ['audience', 'title', 'body', 'created_by', 'published_at'];

    protected $casts = ['published_at' => 'datetime'];

    public function scopeFor(Builder $query, string $audience): Builder
    {
        return $query->whereIn('audience', ['all', $audience])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at');
    }
}
