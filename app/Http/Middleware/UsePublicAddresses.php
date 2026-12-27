<?php

namespace App\Http\Middleware;

use App\Support\RouteTokens;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Send browsers from /students/15 and ?session=1 to matric numbers, codes and session names. */
class UsePublicAddresses
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || ! $request->route()?->getName()) {
            return $next($request);
        }

        $params = $request->route()->parameters();
        $original = $request->route()->originalParameters();
        $replace = [];
        $query = $request->query();
        $queryChanged = false;

        foreach (['student', 'applicant', 'course', 'sheet'] as $name) {
            if (! isset($original[$name]) || ! ctype_digit((string) $original[$name])) {
                continue;
            }
            $pretty = RouteTokens::prettyPath($name, $params[$name] ?? null);
            if ($pretty && $pretty !== (string) $original[$name]) {
                $replace[$name] = $pretty;
            }
            if ($name === 'sheet' && ($params['sheet'] ?? null) instanceof \App\Models\ScoreSheet && empty($query['session'])) {
                $params['sheet']->loadMissing('session');
                $query['session'] = RouteTokens::sessionKey($params['sheet']->session);
                $queryChanged = true;
            }
        }

        foreach (['session', 'programme', 'course', 'faculty', 'department', 'state'] as $key) {
            if (! isset($query[$key]) || ! is_scalar($query[$key])) {
                continue;
            }
            $pretty = RouteTokens::prettyQuery($key, (string) $query[$key]);
            if ($pretty && $pretty !== (string) $query[$key]) {
                $query[$key] = $pretty;
                $queryChanged = true;
            }
        }

        if ($replace === [] && ! $queryChanged) {
            return $next($request);
        }

        return redirect()->route(
            $request->route()->getName(),
            array_merge($query, $original, $replace),
        );
    }
}
