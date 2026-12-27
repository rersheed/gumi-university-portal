<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostelRoom extends Model
{
    protected $attributes = ['is_available' => true, 'capacity' => 4, 'block' => 'A'];

    protected $fillable = ['hostel_id', 'block', 'room_no', 'capacity', 'is_available'];

    protected $casts = ['is_available' => 'boolean'];

    public function hostel(): BelongsTo
    {
        return $this->belongsTo(Hostel::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(HostelAllocation::class);
    }

    public function getLabelAttribute(): string
    {
        return "Block {$this->block}, Room {$this->room_no}";
    }
}
