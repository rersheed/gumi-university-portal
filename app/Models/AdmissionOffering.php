<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A programme opened for one school in one session. */
class AdmissionOffering extends Model
{
    public $timestamps = false;

    protected $fillable = ['session_id', 'admission_school_id', 'programme_id', 'is_open'];

    protected function casts(): array
    {
        return ['is_open' => 'boolean'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(AdmissionSchool::class, 'admission_school_id');
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class, 'session_id');
    }
}
