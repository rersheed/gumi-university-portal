<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostelAllocation extends Model
{
    protected $fillable = ['session_id', 'student_id', 'hostel_room_id', 'bed_no', 'status', 'invoice_id', 'expires_at', 'allocated_by'];

    protected $casts = ['expires_at' => 'datetime'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(HostelRoom::class, 'hostel_room_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** Reservations that still hold a bed: confirmed, or reserved and not yet expired. */
    public function scopeHolding(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->where('status', 'confirmed')
            ->orWhere(fn ($w) => $w->where('status', 'reserved')->where(fn ($e) => $e->whereNull('expires_at')->orWhere('expires_at', '>', now()))));
    }
}
