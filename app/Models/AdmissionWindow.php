<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionWindow extends Model
{
    public $timestamps = false;

    protected $fillable = ['session_id', 'admission_school_id', 'is_open', 'opens_on', 'closes_on'];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'opens_on' => 'date:Y-m-d',
            'closes_on' => 'date:Y-m-d',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(AdmissionSchool::class, 'admission_school_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }

    /** "off" (switched off), "upcoming" (before the opening date), "ended" (after the closing date) or "open". */
    public function state(): string
    {
        $today = now()->startOfDay();

        return match (true) {
            ! $this->is_open => 'off',
            $this->opens_on && $today->lt($this->opens_on) => 'upcoming',
            $this->closes_on && $today->gt($this->closes_on) => 'ended',
            default => 'open',
        };
    }

    public function isOpenNow(): bool
    {
        if (! $this->is_open) {
            return false;
        }

        $today = now()->startOfDay();
        if ($this->opens_on && $today->lt($this->opens_on)) {
            return false;
        }
        if ($this->closes_on && $today->gt($this->closes_on)) {
            return false;
        }

        return true;
    }
}
