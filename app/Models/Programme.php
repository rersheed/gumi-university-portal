<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Programme extends Model
{
    protected $fillable = [
        'department_id', 'name', 'code', 'award', 'level_type', 'study_mode',
        'duration_years', 'levels', 'min_units', 'max_units', 'is_active',
        'slug', 'summary', 'utme_cutoff', 'entry_modes', 'utme_subjects', 'olevel_requirements', 'de_requirements', 'study_topics', 'show_publicly',
    ];

    protected $casts = [
        'is_active' => 'boolean', 'levels' => 'array', 'entry_modes' => 'array', 'study_topics' => 'array',
        'show_publicly' => 'boolean', 'utme_cutoff' => 'integer',
    ];

    /** Every programme gets a unique public address, e.g. /programmes/bsc-computer-science. */
    protected static function booted(): void
    {
        static::saving(function (Programme $p) {
            if (blank($p->slug)) {
                $base = \Illuminate\Support\Str::slug($p->award.' '.$p->name) ?: 'programme';
                $slug = $base;
                for ($n = 2; static::query()->where('slug', $slug)->when($p->exists, fn ($q) => $q->whereKeyNot($p->id))->exists(); $n++) {
                    $slug = "{$base}-{$n}";
                }
                $p->slug = $slug;
            }
        });
    }

    /** Programmes guests can see on the public pages. */
    public function scopePublished($query)
    {
        return $query->where('is_active', true)->where('show_publicly', true);
    }

    /** How applicants can enter: set on the public page, otherwise PG for postgraduate and UTME/DE for undergraduate. */
    public function publicEntryModes(): array
    {
        return $this->entry_modes ?: ($this->level_type === 'PG' ? ['PG'] : ['UTME', 'DE']);
    }

    protected $appends = ['display_name'];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function curriculum(): HasMany
    {
        return $this->hasMany(ProgrammeCourse::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return "{$this->award} {$this->name}";
    }

    /** Levels a programme would have without the admin choosing: PG 700-800, UG 100 up to its duration. */
    public static function defaultLevels(string $levelType, int $durationYears): array
    {
        return $levelType === 'PG' ? [700, 800] : array_map(fn ($y) => $y * 100, range(1, max(1, min(9, $durationYears))));
    }

    /** The levels this programme has, lowest first (set under Setup > Programmes). */
    public function levelList(): array
    {
        $levels = array_values(array_unique(array_map('intval', $this->levels ?: self::defaultLevels($this->level_type ?? 'UG', (int) ($this->duration_years ?: 4)))));
        sort($levels);

        return $levels;
    }

    /** Where new students start; Direct Entry starts at the second level when there is one. */
    public function entryLevel(?string $entryMode = null): int
    {
        $levels = $this->levelList();

        return $entryMode === 'DE' && isset($levels[1]) ? $levels[1] : $levels[0];
    }

    /** Final level for this programme, e.g. 400 for a 4-year degree. */
    public function finalLevel(): int
    {
        $levels = $this->levelList();

        return end($levels);
    }

    public function hasLevel(int $level): bool
    {
        return in_array($level, $this->levelList(), true);
    }
}
