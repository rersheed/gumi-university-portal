<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultVerification extends Model
{
    public const STATUSES = [
        'awaiting_payment' => 'Awaiting payment',
        'pending' => 'Being checked',
        'upheld' => 'Score confirmed',
        'corrected' => 'Score corrected',
    ];

    protected $fillable = ['student_id', 'result_id', 'reason', 'status', 'invoice_id', 'old_total', 'new_total', 'response', 'handled_by', 'handled_at'];

    protected $casts = ['old_total' => 'float', 'new_total' => 'float', 'handled_at' => 'datetime'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function result(): BelongsTo
    {
        return $this->belongsTo(Result::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'handled_by');
    }
}
