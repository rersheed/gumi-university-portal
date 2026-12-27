<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Editable text pages: exam rules, misconduct penalties, user guide, matriculation oath, hostel rules. */
class Page extends Model
{
    public const SLUGS = [
        'exam-rules' => 'Examination rules and regulations',
        'misconduct-penalties' => 'Academic misconduct penalties',
        'user-guide' => 'Student portal user guide',
        'matriculation-oath' => 'Matriculation oath',
        'hostel-rules' => 'Hostel rules',
        'admission-requirements' => 'General admission requirements (public page)',
        'screening-checklist' => 'What to bring to screening (public page)',
    ];

    protected $fillable = ['slug', 'title', 'body', 'updated_by'];

    public function updatedBy(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Staff::class, 'updated_by');
    }

    public static function text(string $slug): ?self
    {
        return static::query()->where('slug', $slug)->first();
    }
}
