<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Portal-wide switches set by the admin. Known keys and their defaults are in DEFAULTS;
 * a key that has never been saved returns its default.
 */
class PortalSetting extends Model
{
    public const DEFAULTS = [
        'lock_applicant_name' => true,   // the name given at sign-up cannot be changed by the applicant
        'lock_applicant_photo' => true,  // the passport photo cannot be replaced once uploaded
    ];

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public static function get(string $key): mixed
    {
        $row = rescue(fn () => static::query()->find($key), null, false);

        return $row ? $row->value : (self::DEFAULTS[$key] ?? null);
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
