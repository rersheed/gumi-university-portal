<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $fillable = ['department_id', 'code', 'title', 'units', 'level', 'semester'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(CourseAllocation::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(CourseRegistration::class);
    }

    public function scoreSheets(): HasMany
    {
        return $this->hasMany(ScoreSheet::class);
    }

    /** Codes shared by more than one course (imported curricula), looked up once per request. */
    private static ?array $sharedCodes = null;

    /** The course code in URLs (/exams/sheets/CSC203), or the id when another course has the same code. */
    public function getRouteKey(): mixed
    {
        self::$sharedCodes ??= array_flip(self::query()->select('code')->groupBy('code')->havingRaw('COUNT(*) > 1')->pluck('code')->all());

        return isset(self::$sharedCodes[$this->code]) ? $this->getKey() : $this->code;
    }

    public static function forgetSharedCodes(): void
    {
        self::$sharedCodes = null;
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::forgetSharedCodes());
        static::deleted(fn () => self::forgetSharedCodes());
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if (ctype_digit((string) $value)) {
            return $this->whereKey($value)->first();
        }

        // A shared code is ambiguous; links for those courses use the id instead.
        $matches = $this->where('code', $value)->limit(2)->get();

        return $matches->count() === 1 ? $matches->first() : null;
    }
}
