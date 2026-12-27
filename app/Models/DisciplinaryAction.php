<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisciplinaryAction extends Model
{
    public const ACTIONS = [
        'warning' => 'Warning',
        'suspension' => 'Suspension',
        'rustication' => 'Rustication',
        'expulsion' => 'Expulsion',
    ];

    protected $fillable = ['student_id', 'offence', 'details', 'action', 'starts_on', 'ends_on', 'reference', 'status', 'recorded_by'];

    protected $casts = ['starts_on' => 'date:Y-m-d', 'ends_on' => 'date:Y-m-d'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'recorded_by');
    }

    /** Suspension and rustication bar the student; expulsion withdraws them; a warning changes nothing. */
    public function studentStatus(): ?string
    {
        return match ($this->action) {
            'suspension', 'rustication' => 'suspended',
            'expulsion' => 'withdrawn',
            default => null,
        };
    }
}
