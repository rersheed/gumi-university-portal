<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Invoice extends Model
{
    public const PURPOSES = [
        'application' => 'Application fee',
        'acceptance' => 'Acceptance fee',
        'school_fees' => 'School fees',
        'hostel' => 'Accommodation fee',
        'verification' => 'Result verification fee',
    ];

    public const STATUSES = ['pending' => 'Pending', 'part_paid' => 'Part paid', 'paid' => 'Paid', 'cancelled' => 'Cancelled'];

    protected $attributes = ['status' => 'pending', 'amount_paid' => 0];

    protected $fillable = [
        'reference', 'payable_type', 'payable_id', 'session_id', 'purpose', 'amount', 'amount_paid', 'next_amount',
        'status', 'gateway', 'gateway_reference', 'note', 'paid_at',
    ];

    protected $casts = ['amount' => 'float', 'amount_paid' => 'float', 'next_amount' => 'float', 'paid_at' => 'datetime'];

    protected $appends = ['purpose_label', 'balance'];

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class)->orderBy('paid_at');
    }

    public function getBalanceAttribute(): float
    {
        return max(0, round((float) $this->amount - (float) $this->amount_paid, 2));
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }

    public function getPurposeLabelAttribute(): string
    {
        return self::PURPOSES[$this->purpose] ?? $this->purpose;
    }
}
