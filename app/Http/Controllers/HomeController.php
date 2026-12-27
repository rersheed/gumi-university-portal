<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\Announcement;
use App\Support\AdmissionsHost;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $session = rescue(fn () => AcademicSession::current(), null, false);

        return Inertia::render('Home', [
            'session' => $session?->only(['name', 'admission_open', 'registration_open', 'current_semester']),
            'applyHref' => AdmissionsHost::url('/apply/schools'),
            // The public admissions pages live on the admissions site.
            'publicLinks' => [
                'programmes' => AdmissionsHost::home(),
                'fees' => AdmissionsHost::url('/fees-and-how-to-apply'),
                'contact' => AdmissionsHost::url('/contact'),
            ],
            // Upcoming admission dates (Staff portal > Academic calendar, category "Admissions").
            'keyDates' => rescue(fn () => \App\Models\CalendarEvent::query()->where('category', 'admissions')
                ->where(fn ($q) => $q->whereDate('starts_on', '>=', now()->toDateString())->orWhereDate('ends_on', '>=', now()->toDateString()))
                ->orderBy('starts_on')->limit(4)->get(['title', 'starts_on', 'ends_on'])
                ->map(fn ($e) => ['title' => $e->title, 'starts_on' => $e->starts_on?->format('j M Y'), 'ends_on' => $e->ends_on?->format('j M Y')]), [], false),
            'announcements' => rescue(fn () => Announcement::for('all')->limit(3)->get(['id', 'title', 'body', 'published_at']), [], false),
        ]);
    }
}
