<?php

namespace App\Support;

use App\Models\Staff;

/**
 * Staff numbers are SP/1011 (senior staff) or JP/1234 (junior staff): the prefix gives the category and the
 * number after the slash is the staff member's row number. Row numbers form one sequence across both prefixes.
 */
class StaffNumber
{
    public const PATTERN = '#^(SP|JP)/([0-9]{1,6})$#';

    public const CATEGORIES = ['SP' => 'Senior staff', 'JP' => 'Junior staff'];

    /** Tidies what someone typed: "sp1011", "SP 1011" and "sp/1011" all become "SP/1011". Anything else is returned trimmed. */
    public static function normalise(?string $value): string
    {
        $value = strtoupper(trim((string) $value));

        return preg_match('#^(SP|JP)\s*/?\s*([0-9]{1,6})$#', $value, $m) ? "{$m[1]}/{$m[2]}" : $value;
    }

    public static function isValid(?string $value): bool
    {
        return (bool) preg_match(self::PATTERN, (string) $value);
    }

    /** "SP" or "JP", or null for a number in another format (e.g. imported from the old portal). */
    public static function prefix(?string $value): ?string
    {
        return preg_match(self::PATTERN, (string) $value, $m) ? $m[1] : null;
    }

    public static function category(?string $value): ?string
    {
        return self::CATEGORIES[self::prefix($value)] ?? null;
    }

    /** The next free row number across SP and JP. */
    public static function nextRow(): int
    {
        $max = Staff::query()
            ->where(fn ($q) => $q->where('staff_no', 'like', 'SP/%')->orWhere('staff_no', 'like', 'JP/%'))
            ->pluck('staff_no')
            ->map(fn ($no) => self::isValid($no) ? (int) substr($no, 3) : 0)
            ->max();

        return ($max ?: 0) + 1;
    }

    /** True when the row number is already used under either prefix (SP/1011 and JP/1011 cannot both exist). */
    public static function rowTaken(string $value, ?int $ignoreStaffId = null): bool
    {
        if (! self::isValid($value)) {
            return false;
        }
        $row = substr($value, 3);

        return Staff::query()
            ->whereIn('staff_no', ["SP/{$row}", "JP/{$row}"])
            ->when($ignoreStaffId, fn ($q) => $q->where('id', '!=', $ignoreStaffId))
            ->exists();
    }
}
