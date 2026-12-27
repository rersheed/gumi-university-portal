<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionSchool extends Model
{
    public const MODES = [
        'UTME' => ['label' => 'UTME', 'note' => '100 level, through JAMB'],
        'DE' => ['label' => 'Direct Entry', 'note' => '200 level, with A-level or ND'],
        'PG' => ['label' => 'Postgraduate', 'note' => 'Masters and postgraduate diplomas'],
        'DIPLOMA' => ['label' => 'Diploma', 'note' => 'A diploma programme'],
        'CCE' => ['label' => 'Continuing education', 'note' => 'Part-time or sandwich study'],
        'REMEDIAL' => ['label' => 'Remedial', 'note' => 'Basic and remedial studies'],
    ];

    public const KINDS = [
        'college' => 'College',
        'school' => 'School',
        'institution' => 'Institution',
        'directorate' => 'Directorate',
    ];

    protected $attributes = ['kind' => 'school', 'accepts_applications' => true];

    protected $fillable = [
        'parent_id', 'code', 'slug', 'kind', 'accepts_applications', 'name', 'audience', 'summary', 'entry_modes', 'sort',
    ];

    protected function casts(): array
    {
        return ['entry_modes' => 'array', 'accepts_applications' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function windows(): HasMany
    {
        return $this->hasMany(AdmissionWindow::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(UnitAssignment::class);
    }

    public function offerings(): HasMany
    {
        return $this->hasMany(AdmissionOffering::class);
    }

    /** Programmes this school can open: degree, part-time, diploma or remedial, from its entry modes. */
    public function candidateProgrammes()
    {
        $modes = collect($this->entry_modes ?? []);
        $query = Programme::query()->where('is_active', true);

        return $query->where(function ($inner) use ($modes) {
            $matched = false;
            if ($modes->contains('PG')) {
                $inner->orWhere('level_type', 'PG');
                $matched = true;
            }
            if ($modes->contains('DIPLOMA')) {
                $inner->orWhere('award', 'Diploma');
                $matched = true;
            }
            if ($modes->contains('REMEDIAL')) {
                $inner->orWhere('award', 'Remedial');
                $matched = true;
            }
            if ($modes->contains('CCE')) {
                $inner->orWhere(fn ($part) => $part->where('level_type', 'UG')->whereIn('study_mode', ['part_time', 'professional'])->where('award', '!=', 'Diploma'));
                $matched = true;
            }
            if ($modes->intersect(['UTME', 'DE'])->isNotEmpty() || ! $matched) {
                $inner->orWhere(fn ($degree) => $degree->where('level_type', 'UG')->where('study_mode', 'regular')->whereNotIn('award', ['Diploma', 'Remedial']));
            }
        });
    }

    /** @param \Illuminate\Database\Eloquent\Builder<AdmissionOffering> $query */
    public static function constrainOpenOfferings($query, ?AcademicSession $session): void
    {
        if (! $session) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where('session_id', $session->id)
            ->where('is_open', true)
            ->with('programme.department.faculty:id,name');
    }

    /** @return array<int, array{code: string, name: string, faculty: ?string, department: ?string, open: bool}> */
    public function programmeChoices(?AcademicSession $session): array
    {
        $open = $session
            ? $this->offerings()->where('session_id', $session->id)->where('is_open', true)->pluck('programme_id')
            : collect();

        return $this->candidateProgrammes()
            ->with('department.faculty:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Programme $programme) => [
                'code' => $programme->code,
                'name' => $programme->display_name,
                'faculty' => $programme->department->faculty->name,
                'department' => $programme->department->name,
                'open' => $open->contains($programme->id),
            ])
            ->sortBy([['faculty', 'asc'], ['name', 'asc']])
            ->values()
            ->all();
    }

    public function scopeApplicationForms($query)
    {
        return $query->where('accepts_applications', true);
    }

    public function isAccepting(?AcademicSession $session): bool
    {
        if (! $session) {
            return false;
        }

        $window = $this->windows->firstWhere('session_id', $session->id)
            ?? $this->windows()->where('session_id', $session->id)->first();

        if ($window) {
            return $window->isOpenNow();
        }

        return $this->code === 'UG' && (bool) $session->admission_open;
    }

    /**
     * Shown to applicants: the form is switched on, within its dates, and has at least one programme
     * switched on. A form with no programmes open cannot take an application, so it is not offered.
     */
    public function isOpenToApplicants(?AcademicSession $session): bool
    {
        if (! $session || ! $this->accepts_applications || ! $this->isAccepting($session)) {
            return false;
        }

        $offerings = $this->relationLoaded('offerings')
            ? $this->offerings
            : $this->offerings()->where('session_id', $session->id)->where('is_open', true)->get();

        return $offerings->where('session_id', $session->id)->where('is_open', true)->isNotEmpty();
    }

    /** @return array<int, array{value: string, label: string, note: string}> */
    public function modeOptions(): array
    {
        return collect($this->entry_modes)
            ->map(fn (string $mode) => ['value' => $mode, ...(self::MODES[$mode] ?? ['label' => $mode, 'note' => ''])])
            ->values()
            ->all();
    }

    public function toPublic(?AcademicSession $session): array
    {
        $window = $session ? $this->windows->firstWhere('session_id', $session->id) : null;

        $public = [
            'slug' => $this->slug,
            'code' => $this->code,
            'kind' => $this->kind,
            'kind_label' => self::KINDS[$this->kind] ?? $this->kind,
            'name' => $this->name,
            'within' => $this->parent?->name,
            'audience' => $this->audience,
            'summary' => $this->summary,
            'open' => $this->isAccepting($session),
            // Open and with at least one programme switched on: what the apply pages list.
            'offered' => $this->isOpenToApplicants($session),
            'opens_on' => $window?->opens_on ? \Illuminate\Support\Carbon::parse($window->opens_on)->format('j M Y') : null,
            'closes_on' => $window?->closes_on ? \Illuminate\Support\Carbon::parse($window->closes_on)->format('j M Y') : null,
            // For staff editing: the switch, the raw dates and the state ("open", "upcoming", "ended", "off").
            'window' => [
                'is_open' => (bool) $window?->is_open,
                'opens_on' => $window?->opens_on?->toDateString(),
                'closes_on' => $window?->closes_on?->toDateString(),
                'state' => $window ? $window->state() : ($this->isAccepting($session) ? 'open' : 'off'),
            ],
            'modes' => $this->modeOptions(),
            'programmes' => $this->publicProgrammes(),
        ];

        if ($this->relationLoaded('children')) {
            $public['children'] = $this->children
                ->where('accepts_applications', true)
                ->map(fn (self $child) => $child->toPublic($session))
                ->values();
        }

        return $public;
    }

    /** @return array<int, array{code: string, name: string, faculty: ?string, department: ?string, duration: int, mode: ?string}> */
    private function publicProgrammes(): array
    {
        if (! $this->relationLoaded('offerings')) {
            return [];
        }

        return $this->offerings
            ->filter(fn (AdmissionOffering $offering) => $offering->programme?->is_active)
            ->map(fn (AdmissionOffering $offering) => [
                'code' => $offering->programme->code,
                'slug' => $offering->programme->show_publicly ? $offering->programme->slug : null,
                'name' => $offering->programme->display_name,
                'faculty' => $offering->programme->department?->faculty?->name,
                'department' => $offering->programme->department?->name,
                'duration' => $offering->programme->duration_years,
                'mode' => match ($offering->programme->study_mode) {
                    'part_time' => 'Part-time',
                    'professional' => 'Professional',
                    default => null,
                },
            ])
            ->sortBy([['faculty', 'asc'], ['name', 'asc']])
            ->values()
            ->all();
    }
}
