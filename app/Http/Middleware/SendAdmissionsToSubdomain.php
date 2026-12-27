<?php

namespace App\Http\Middleware;

use App\Support\AdmissionsHost;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class SendAdmissionsToSubdomain
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($to = AdmissionsHost::away($request)) {
            return redirect()->away($to);
        }

        if (AdmissionsHost::isApplyRequest($request)) {
            URL::forceRootUrl(rtrim((string) config('university.apply_url'), '/'));

            if ($request->is('student', 'student/*', 'staff', 'staff/*', 'exams', 'exams/*')) {
                return redirect()->away(rtrim((string) config('app.url'), '/').'/'.$request->path());
            }
        }

        return $next($request);
    }
}
