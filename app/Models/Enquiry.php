<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A question sent from the public Contact page, answered by Admissions or ICT. */
class Enquiry extends Model
{
    public const TOPICS = [
        'programmes' => 'Programmes and requirements',
        'payments' => 'Payments and receipts',
        'portal' => 'Signing in or using the portal',
        'screening' => 'Screening and admission',
    ];

    public const STATUSES = ['new' => 'New', 'answered' => 'Answered', 'closed' => 'Closed'];

    protected $fillable = ['name', 'email', 'jamb_reg_no', 'topic', 'message', 'status', 'handled_by', 'handled_at'];

    protected $casts = ['handled_at' => 'datetime'];

    public function handler(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'handled_by');
    }
}
