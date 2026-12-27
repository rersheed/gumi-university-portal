<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AcademicSession extends Model
{
    protected $fillable = [
        'name', 'starts_on', 'ends_on', 'is_current', 'current_semester',
        'registration_open', 'registration_closes_on', 'add_drop_open', 'add_drop_closes_on', 'exam_card_open', 'admission_open',
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'is_current' => 'boolean',
        'registration_open' => 'boolean',
        'registration_closes_on' => 'date:Y-m-d',
        'add_drop_open' => 'boolean',
        'add_drop_closes_on' => 'date:Y-m-d',
        'exam_card_open' => 'boolean',
        'admission_open' => 'boolean',
    ];

    public function registrationIsOpen(): bool
    {
        return $this->registration_open && (! $this->registration_closes_on || now()->startOfDay()->lte($this->registration_closes_on));
    }

    public function addDropIsOpen(): bool
    {
        return $this->add_drop_open && (! $this->add_drop_closes_on || now()->startOfDay()->lte($this->add_drop_closes_on));
    }

    public function windows(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AdmissionWindow::class, 'session_id');
    }

    public static function current(): ?self
    {
        return static::query()->where('is_current', true)->first()
            ?? static::query()->latest('name')->first();
    }

    /** Only one session can be current at a time. */
    public function makeCurrent(): void
    {
        DB::transaction(function () {
            static::query()->where('id', '!=', $this->id)->update(['is_current' => false]);
            $this->update(['is_current' => true]);
        });
    }
}
