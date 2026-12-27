<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    protected $fillable = [
        'staff_id', 'type', 'starts_on', 'ends_on', 'reason', 'status',
        'reviewed_by', 'reviewed_at', 'review_comment',
    ];

    protected $casts = [
        'starts_on' => 'date:Y-m-d',
        'ends_on' => 'date:Y-m-d',
        'reviewed_at' => 'datetime',
    ];

    protected $appends = ['days'];

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'reviewed_by');
    }

    public function getDaysAttribute(): int
    {
        return $this->starts_on && $this->ends_on ? $this->starts_on->diffInDays($this->ends_on) + 1 : 0;
    }
}
