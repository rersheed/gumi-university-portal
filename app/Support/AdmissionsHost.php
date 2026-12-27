<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The public admissions site lives on its own host, for example apply.localhost: the applicant portal (/apply)
 * and the public admissions pages, whose home is the Programmes page at the root of that host.
 */
class AdmissionsHost
{
    /** Public admissions pages: served on the admissions host only. */
    public const PUBLIC_PATHS = ['programmes', 'programmes/*', 'fees-and-how-to-apply', 'contact'];

    public static function configured(): bool
    {
        return (bool) config('university.apply_domain') && (bool) config('university.apply_url') && ! app()->runningUnitTests();
    }

    public static function isApplyRequest(Request $request): bool
    {
        $host = parse_url((string) config('university.apply_url'), PHP_URL_HOST);

        return $host && strcasecmp($request->getHost(), $host) === 0;
    }

    /** Absolute URL on the admissions host, or null when this request should stay put. */
    public static function away(Request $request): ?string
    {
        if (! self::configured() || self::isApplyRequest($request)) {
            return null;
        }
        // The applicant portal, and (for page visits) the public admissions pages, belong on the admissions host.
        $public = $request->is(...self::PUBLIC_PATHS) && $request->isMethod('GET');
        if (! $request->is('apply', 'apply/*') && ! $public) {
            return null;
        }

        $query = $request->getQueryString();

        return rtrim((string) config('university.apply_url'), '/').'/'.$request->path().($query ? '?'.$query : '');
    }

    /** An address on the admissions host (or on this host when no separate admissions host is set). */
    public static function url(string $path = '/'): string
    {
        $path = '/'.ltrim($path, '/');

        return self::configured() ? rtrim((string) config('university.apply_url'), '/').$path : $path;
    }

    /** The home of the admissions site: the public Programmes page. */
    public static function home(): string
    {
        if (self::configured()) {
            return rtrim((string) config('university.apply_url'), '/').'/';
        }

        return '/programmes';
    }
}
