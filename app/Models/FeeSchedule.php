<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeSchedule extends Model
{
    protected $fillable = [
        'fee_item_id', 'session_id', 'level_type', 'faculty_id', 'programme_id', 'level',
        'residency', 'student_type', 'amount', 'is_active',
    ];

    protected $casts = ['amount' => 'float', 'is_active' => 'boolean'];

    public function feeItem(): BelongsTo
    {
        return $this->belongsTo(FeeItem::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }
}
