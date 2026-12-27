<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Whether a level's application form asks for referees, A-level results or a thesis / research proposal,
 * and whether it is optional or required. Set by the admin under Staff portal > Application form setup.
 */
class ApplicationSection extends Model
{
    public const SECTIONS = [
        'referees' => ['label' => 'Referees', 'description' => 'Name, position, organisation and contact details of each referee.'],
        'alevels' => ['label' => 'A-level results', 'description' => 'A-level, IJMB, JUPEB or similar results, up to two sittings.'],
        'proposal' => ['label' => 'Thesis / research proposal', 'description' => 'A PDF upload of the research or thesis proposal.'],
        'guardian' => ['label' => 'Guardian', 'description' => 'Name, relationship, occupation and contact details of a parent or guardian.'],
    ];

    public const MODES = ['off' => 'Not on the form', 'optional' => 'Optional', 'required' => 'Required'];

    public const DEFAULT_REFEREES = 2;

    public const MAX_REFEREES = 3;

    protected $fillable = ['entry_mode', 'section', 'mode', 'count'];

    /**
     * The sections for one level, with defaults for anything not configured.
     *
     * @return array{referees: array{mode: string, count: int}, alevels: array{mode: string}, proposal: array{mode: string}}
     */
    public static function for(?string $entryMode): array
    {
        $rows = $entryMode
            ? rescue(fn () => static::query()->where('entry_mode', $entryMode)->get()->keyBy('section'), collect(), false)
            : collect();

        return collect(self::SECTIONS)->mapWithKeys(fn ($meta, $key) => [$key => array_filter([
            'mode' => $rows[$key]->mode ?? 'off',
            'count' => $key === 'referees' ? (int) ($rows[$key]->count ?? self::DEFAULT_REFEREES) : null,
        ], fn ($v) => $v !== null)])->all();
    }

    /** Just the mode of each section, e.g. ['referees' => 'required', 'alevels' => 'off', 'proposal' => 'optional']. */
    public static function modesFor(?string $entryMode): array
    {
        return collect(self::for($entryMode))->map(fn ($s) => $s['mode'])->all();
    }
}
