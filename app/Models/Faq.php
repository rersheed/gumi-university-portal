<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A question and answer shown on the public Contact page. */
class Faq extends Model
{
    protected $fillable = ['question', 'answer', 'sort_order', 'is_published'];

    protected $casts = ['is_published' => 'boolean', 'sort_order' => 'integer'];

    public function scopePublished($query)
    {
        return $query->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }
}
