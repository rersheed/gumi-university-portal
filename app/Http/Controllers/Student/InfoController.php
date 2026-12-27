<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Models\Page;
use Inertia\Inertia;
use Inertia\Response;

/** Exam rules, misconduct penalties, user guide and the academic calendar. */
class InfoController extends Controller
{
    public const PAGES = ['exam-rules', 'misconduct-penalties', 'user-guide', 'hostel-rules'];

    public function page(string $slug): Response
    {
        abort_unless(in_array($slug, self::PAGES, true), 404);
        $page = Page::text($slug);

        return Inertia::render('Student/InfoPage', [
            'title' => $page?->title ?? Page::SLUGS[$slug],
            'body' => $page?->body,
            'updatedAt' => $page?->updated_at?->format('j M Y'),
        ]);
    }

    public function calendar(): Response
    {
        $session = $this->currentSession();

        return Inertia::render('Student/Calendar', [
            'session' => $session->name,
            'events' => CalendarEvent::query()->where('session_id', $session->id)->orderBy('starts_on')->get(),
            'categories' => CalendarEvent::CATEGORIES,
        ]);
    }
}
